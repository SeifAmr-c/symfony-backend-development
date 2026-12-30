<?php

namespace App\Tests;

class ShopTest extends ApiTestCase
{
    public function testRegisterGivesRoleUser(): void
    {
        $data = $this->send('POST', '/api/register', [
            'fullName' => 'Ali', 'email' => 'ali@test.com', 'password' => 'secret123',
        ]);

        self::assertResponseStatusCodeSame(201);
        self::assertSame(['ROLE_USER'], $data['roles']);
    }

    public function testLogin(): void
    {
        $this->createUser('ali@test.com');

        $this->send('POST', '/api/login', ['email' => 'ali@test.com', 'password' => 'secret123']);
        self::assertResponseStatusCodeSame(200);

        $me = $this->send('GET', '/api/me');
        self::assertSame('ali@test.com', $me['email']);
    }

    public function testCustomerCannotOpenAdministration(): void
    {
        $this->client->loginUser($this->createUser('ali@test.com'));

        $this->send('GET', '/administration');

        self::assertResponseStatusCodeSame(403);
    }

    public function testAddingSameProductUpdatesQuantity(): void
    {
        $id = $this->createProduct('Keyboard', '750.00', 10);
        $this->client->loginUser($this->createUser('ali@test.com'));

        $cart = $this->send('POST', '/api/cart/items', ['productId' => $id, 'quantity' => 2]);
        self::assertResponseStatusCodeSame(201);
        self::assertSame(2, $cart['items'][0]['quantity']);

        $cart = $this->send('POST', '/api/cart/items', ['productId' => $id, 'quantity' => 3]);
        self::assertCount(1, $cart['items']);
        self::assertSame(5, $cart['items'][0]['quantity']);
        self::assertSame('3750.00', $cart['total']);
    }

    public function testCannotAddMoreThanStock(): void
    {
        $id = $this->createProduct('Keyboard', '750.00', 10);
        $this->client->loginUser($this->createUser('ali@test.com'));

        $this->send('POST', '/api/cart/items', ['productId' => $id, 'quantity' => 11]);

        self::assertResponseStatusCodeSame(409);
    }

    public function testUpdateAndRemoveCartItem(): void
    {
        $id = $this->createProduct('Keyboard', '750.00', 10);
        $this->client->loginUser($this->createUser('ali@test.com'));
        $cart = $this->send('POST', '/api/cart/items', ['productId' => $id, 'quantity' => 2]);
        $url = '/api/cart/items/' . $cart['items'][0]['id'];

        $cart = $this->send('PATCH', $url, ['quantity' => 4]);
        self::assertSame(4, $cart['items'][0]['quantity']);

        $cart = $this->send('DELETE', $url);
        self::assertSame([], $cart['items']);
    }

    public function testCheckoutCreatesOrderAndClearsCart(): void
    {
        $id = $this->createProduct('Keyboard', '750.00', 10);
        $this->client->loginUser($this->createUser('ali@test.com'));
        $this->send('POST', '/api/cart/items', ['productId' => $id, 'quantity' => 2]);

        $order = $this->send('POST', '/api/orders');

        self::assertResponseStatusCodeSame(201);
        self::assertSame('1500.00', $order['totalAmount']);
        self::assertSame('Keyboard', $order['orderItems'][0]['productName']);
        self::assertEquals(8, $this->value('SELECT stock_quantity FROM products WHERE id = ?', [$id]));
        self::assertSame([], $this->send('GET', '/api/cart')['items']);
    }

    public function testFailedCheckoutRollsEverythingBack(): void
    {
        $keyboard = $this->createProduct('Keyboard', '750.00', 10);
        $mouse = $this->createProduct('Mouse', '300.00', 5);
        $this->client->loginUser($this->createUser('ali@test.com'));
        $this->send('POST', '/api/cart/items', ['productId' => $keyboard, 'quantity' => 1]);
        $this->send('POST', '/api/cart/items', ['productId' => $mouse, 'quantity' => 5]);

        // Someone else buys most of the mice
        $this->em()->getConnection()->executeStatement('UPDATE products SET stock_quantity = 2 WHERE id = ?', [$mouse]);

        $this->send('POST', '/api/orders');

        self::assertResponseStatusCodeSame(409);
        self::assertEquals(10, $this->value('SELECT stock_quantity FROM products WHERE id = ?', [$keyboard]));
        self::assertEquals(0, $this->value('SELECT COUNT(*) FROM orders'));
        self::assertEquals(2, $this->value('SELECT COUNT(*) FROM cart_items'));
    }

    public function testCannotSeeAnotherUsersOrder(): void
    {
        $id = $this->createProduct('Keyboard', '750.00', 10);
        $this->client->loginUser($this->createUser('ali@test.com'));
        $this->send('POST', '/api/cart/items', ['productId' => $id, 'quantity' => 1]);
        $order = $this->send('POST', '/api/orders');

        $this->client->loginUser($this->createUser('omar@test.com'));
        $this->send('GET', '/api/orders/' . $order['id']);

        self::assertResponseStatusCodeSame(403);
    }

    public function testCartRejectsWrongTypes(): void
{
    $this->client->loginUser($this->createUser('ali@test.com'));

    $data = $this->send('POST', '/api/cart/items', ['productId' => [7, 8]]);

    self::assertResponseStatusCodeSame(422);
    self::assertArrayHasKey('productId', $data['errors']);
}
}
