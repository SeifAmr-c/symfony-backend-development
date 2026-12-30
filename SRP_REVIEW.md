# Single Responsibility Principle review

Scope: every PHP class in `src/` (without `src/Migrations`) and in `tests/`.
Haiku wrote the first draft. The draft was then audited against the code.
The [audit notes](#audit-notes) list what changed.
The findings come from reading the code. The application and the tests were not run.

Verdicts: **violation** (change it), **minor** (change it when you next touch the code), **OK**.

## What to do first

1. Fix the three bugs in [Bugs](#bugs). They matter more than the SRP findings.
2. `ProductController`: replace `fill()` and the manual checks with an input DTO. Move the delete rule to a service.
3. `RegistrationController`: move input validation to a DTO and user creation to a service.
4. `CartService`: move `summary()` to its own class.

`#[MapRequestPayload]` (steps 2 and 3) changes the format of the 422 response.
Check the API clients and the tests before you change it.

## Overview

| Class | Verdict |
|---|---|
| `Controller/Admin/ProductController` | violation |
| `Controller/RegistrationController` | violation |
| `Service/CartService` | violation |
| `Controller/Admin/CategoryController` | minor |
| `Controller/CartController` | minor |
| `Controller/SecurityController` | minor |
| `Service/OrderService` | minor |
| `tests/ShopTest` | minor |
| `Controller/Admin/DashboardController`, `Controller/Admin/OrderController` | OK |
| `Controller/OrderController`, `Controller/StoreController` | OK |
| `Service/StockManagementService` | OK |
| All 7 entities, all 7 repositories | OK |
| `EventListener/LogoutListener`, `DataFixtures/AppFixtures`, `Kernel` | OK |
| `tests/ApiTestCase`, `tests/Service/StockManagementServiceTest` | OK |

## Controllers

### `src/Controller/Admin/ProductController.php`: violation

The class handles HTTP, maps input to the entity, and decides how a product is deleted.

| Method | Verdict | Reason |
|---|---|---|
| `__construct()` | OK | Injects dependencies. |
| `index()` (32-43) | minor | Computes pagination. See [Duplication](#duplication). |
| `show()` | OK | Returns one product. |
| `create()` (52-74) | minor | Checks the stock type by hand (55-59), sets defaults, validates, saves. |
| `update()` | OK | Maps, validates, saves. |
| `stock()` (91-108) | OK | Checks input and calls `StockManagementService`. See bug 1. |
| `delete()` (111-124) | violation | Decides between deactivation and removal (113-121). This is a business rule. |
| `fill()` (127-144) | minor | Maps and casts fields, and loads the category. See bugs 2 and 3. |
| `productJson()` | OK | Serialization helper. |
| `getErrors()` | minor | Same code as in `CategoryController`. |

Fix:
- `delete()`: add `ProductDeletionService::delete(Product $product): bool`. The result says if the product was removed or deactivated. The controller chooses the response.
- `fill()` and `create()`: add a `ProductInput` DTO with type and validation constraints, mapped with `#[MapRequestPayload]`. `PATCH` must still change only the fields that were sent.

### `src/Controller/RegistrationController.php`: violation

| Method | Verdict | Reason |
|---|---|---|
| `register()` (18-61) | violation | Maps input, validates the entity, holds the password rule (39-42), hashes, saves, and builds the response. |

Another entry point, such as a console command, cannot reuse the password rule or the user creation.

Fix:
- `RegistrationInput` DTO with the password constraints, mapped with `#[MapRequestPayload]`. `UniqueEntity` stays on `User`, so the user still has to be validated.
- `UserRegistrationService::register(RegistrationInput $input): User` for validation, hashing and saving.
- A serializer group for the response (see [Duplication](#duplication)).

### `src/Controller/Admin/CategoryController.php`: minor

| Method | Verdict | Reason |
|---|---|---|
| `__construct()`, `index()`, `show()`, `categoryJson()` | OK | Small and focused. |
| `create()` (38-54) | minor | Maps input by hand. See bug 2. |
| `update()` (57-75) | minor | Maps input by hand. See bug 2. |
| `delete()` (78-92) | minor | Holds the rule "a category with products cannot be deleted" (80-86). |
| `getErrors()` (99-107) | minor | Same code as in `ProductController`. |

Fix: use an input DTO. The delete rule is four lines with one caller. Move it to a service when a second caller appears.

### `src/Controller/CartController.php`: minor

| Method | Verdict | Reason |
|---|---|---|
| `__construct()`, `show()` | OK | Delegates to `CartService`. |
| `add()` (28-49) | minor | Checks the quantity by hand and casts `productId`. See bug 2. |
| `update()` (52-72) | minor | Repeats the quantity check and the item lookup. |
| `remove()` (75-85) | OK | Looks up the item and delegates. |
| `invalidQuantity()` | OK | Shared error response. |

Fix: input DTOs for `add()` and `update()`.

### `src/Controller/SecurityController.php`: minor

| Method | Verdict | Reason |
|---|---|---|
| `login()` (14-26) | minor | Builds the same user array as `me()`. |
| `logout()` | OK | The firewall handles the route. |
| `me()` (35-47) | minor | Builds the same user array as `login()`. |

### Controllers with verdict OK

| Class and method | Note |
|---|---|
| `Controller/OrderController::checkout()` | Calls `OrderService` and maps the domain error. |
| `Controller/OrderController::index()`, `show()` | Read orders. The ownership check in `show()` can become a voter if a second action needs it. |
| `Controller/StoreController::products()` | Reads the query, calls the repository, returns a page. |
| `Controller/StoreController::product()`, `categories()` | One read each. |
| `Admin/OrderController::index()` | Filters and paginates. |
| `Admin/OrderController::show()`, `update()` | `update()` delegates the status rules to `OrderService`. |
| `Admin/OrderController::orderJson()`, `invalidStatus()` | Response helpers. |
| `Admin/DashboardController::index()` | Returns a fixed message. |

## Services

### `src/Service/CartService.php`: violation

The class changes the cart and also builds the API response.

| Method | Verdict | Reason |
|---|---|---|
| `__construct()` | OK | Injects dependencies. |
| `getCart()` (15-26) | minor | A getter that also creates and persists a cart. |
| `add()` (28-52) | OK | One use case: merge, check stock, save. |
| `update()` (54-61) | OK | One use case. |
| `remove()` (63-67) | OK | One use case. |
| `findItem()` (70-79) | minor | A read that calls `getCart()`, so it can persist a cart. |
| `summary()` (81-102) | violation | Computes prices and defines the JSON shape. |
| `checkAvailable()` (104-113) | OK | One rule. |

Fix:
- Move `summary()` to `CartPresenter::present(?Cart $cart): array`. The controller calls it.
- `findItem()` and the presenter read `$user->getCart()` and treat `null` as an empty cart. Only `add()` creates a cart.
- `Cart::addCartItem()` and `removeCartItem()` already call `touch()`, so the call at line 50 is redundant.

### `src/Service/OrderService.php`: minor

| Method | Verdict | Reason |
|---|---|---|
| `__construct()` | OK | Injects dependencies. |
| `checkout()` (18-76) | minor | One use case, but the closure also locks rows, builds order lines, computes the total and empties the cart. |
| `changeStatus()` (78-99) | minor | Checks the current status, restores stock on cancellation, sets the status. |

Fix:
- Extract private methods first: `buildOrderItem(Product $product, int $quantity): OrderItem` (58-63) and `restoreStock(Order $order): void` (88-94). New classes are not needed yet.
- The product must be locked before its price is read (46-47). Keep that order.
- Line 39 sets `pending`, which `Order::__construct()` already sets.

### `src/Service/StockManagementService.php`: OK

| Method | Verdict | Reason |
|---|---|---|
| `adjust()` | OK | Changes the stock and refuses a negative result. |

## Entities: all OK

Each entity holds the data, the mapping and the constraints of one table.

| Methods | Verdict | Note |
|---|---|---|
| Constructors of `Cart`, `Category`, `Order`, `Product`, `User` | OK | Set initial values. `CartItem` and `OrderItem` have none. |
| Getters and setters of all entities | OK | State access only. |
| `add*()` and `remove*()` of `Cart`, `Category`, `Order`, `Product`, `User` | OK | Keep both sides of a relation in step. |
| `Cart::touch()`, `Product::touch()` | OK | Set `updatedAt`. |
| `Product::setCreationDate()` | minor | Sets `createdAt` again. The constructor already sets it (76). Remove one of the two. |
| `User::getUserIdentifier()`, `getRoles()` | OK | Required by the security interfaces. |
| `User::setCart()` | OK | Sets the owning side of the relation. |

## Repositories: all OK

| Method | Verdict | Note |
|---|---|---|
| `ProductRepository::findForStore()` | OK | One query: filter, sort, paginate. |
| Constructors of all 7 repositories | OK | Bind the entity class. |

Six repositories contain only the constructor and commented-out example code. The comments can be deleted.

## Other classes: all OK

| Class and method | Note |
|---|---|
| `LogoutListener::__invoke()` | Sets the logout response. |
| `AppFixtures::__construct()`, `load()` | Creates development data. |
| `Kernel::getAllowedEnvs()` | Called by Symfony's `KernelTrait` to check `APP_ENV`. |

## Tests

### `tests/ApiTestCase.php`: OK

`setUp()`, `em()`, `createUser()`, `createProduct()`, `send()` and `value()` are shared test helpers. Each does one thing.

### `tests/ShopTest.php`: minor

The class covers registration, login, admin access, the cart, checkout and order access.
Each of the 9 test methods checks one behavior (`testLogin()` also checks `/api/me`).

Fix: split into `RegistrationTest`, `SecurityTest`, `CartTest` and `OrderTest`.

### `tests/Service/StockManagementServiceTest.php`: OK

`testStockIsChanged()` and `testStockCannotGoBelowZero()` check one behavior each.

## Duplication

| Logic | Where | Fix |
|---|---|---|
| Violations to error array | `RegistrationController` 34-36, `getErrors()` in `ProductController` and `CategoryController` | Goes away with `#[MapRequestPayload]`. |
| User response array | `SecurityController` 20-25 and 41-46, `RegistrationController` 55-60 | Serializer group on `User`. |
| Page number, offset, page count | `StoreController`, `Admin/ProductController`, `Admin/OrderController` | One helper. Use `OffsetPaginator` as `ProductRepository` does. |
| Line total with `bcmul` and `bcadd` | `CartService` 88-89, `OrderService` 55-56 | One price calculator. |

## Bugs

These are not SRP findings. Write a failing test for each one before the fix.

1. **A stock change by an admin can overwrite a checkout.**
   `ProductController::stock()` (91-105) reads the product without a lock and writes a new total.
   `OrderService::checkout()` locks the product (47), but the admin request has already read the old value.
   Example: stock is 10, a checkout takes 2 while an admin adds 5. The stock can end at 15 instead of 13.
   Fix: in `stock()`, use a transaction and `refresh()` with `LockMode::PESSIMISTIC_WRITE` before `adjust()`.

2. **Input of the wrong type is not rejected.**
   An array for `name`, `description`, `fullName` or `email` causes a `TypeError` (HTTP 500 instead of 422).
   A non-empty array for `categoryId` (`ProductController` 142) or `productId` (`CartController` 37) is cast to `1`, so the request uses record 1.
   Fix: input DTOs with typed properties.

3. **`isActive: "false"` activates the product.**
   `ProductController` 139 casts with `(bool)`, and `(bool) "false"` is `true`.
   Fix: a `bool` property in the DTO.

## Audit notes

Changes made to the Haiku draft:

| Draft claim | Result |
|---|---|
| `Kernel::getAllowedEnvs()` is dead code. | Wrong. `KernelTrait` calls it. Removing it would remove the `APP_ENV` check. |
| Emails that differ only in case can both register. | Wrong for this setup. `.env.local` uses MySQL, and the `users` table uses `utf8mb4_unicode_ci`, which ignores case. The draft assumed PostgreSQL from `.env`. |
| Stock and concurrency | Missed. Added as bug 1. |
| Arrays cast to id `1` | Missed. Added to bug 2. |
| `createdAt` set twice in `Product` | Missed. Added. |
| Create every cart at registration and make `getCart()` throw. | Rejected. Existing users without a cart would get an error. |
| One service for both deletion rules. | Rejected. The two rules change for different reasons. |
| `OrderFactory` and `StockRestorer` classes | Reduced to private methods. |
| `ShopTest` violation, `ApiTestCase` minor | Lowered to minor and OK. |
| `fill()` violation, `getCart()` violation | Lowered to minor. |
| Test user helper duplicates the registration test. | Rejected. The test checks the registration endpoint. |
| Entity and constructor methods | The draft skipped most of them. Added as grouped rows. |
