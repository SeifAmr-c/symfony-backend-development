<?php

namespace App\Tests;

use App\Entity\User;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use App\Entity\Product;
use App\Service\ProductService;

class ProductApiTest extends ApiTestCase
{
    private const URL = '/administration/products';

    public function testStockChangeUsesTheLatestStock(): void
    {
        $id = $this->createProduct('Keyboard', '750.00', 10);
        $product = $this->em()->find(Product::class, $id);   // the admin reads 10

        // A checkout takes 2 in the meantime
        $this->em()->getConnection()->executeStatement('UPDATE products SET stock_quantity = 8 WHERE id = ?', [$id]);

        static::getContainer()->get(ProductService::class)->changeStock($product, 5);

        self::assertEquals(13, $this->value('SELECT stock_quantity FROM products WHERE id = ?', [$id]));
    }

    public function testBusinessErrorsKeepTheirFormat(): void
    {
        $this->client->loginUser($this->createAdmin());

        $data = $this->send('POST', self::URL, ['price' => -5, 'categoryId' => 9999]);

        self::assertResponseStatusCodeSame(422);
        self::assertEqualsCanonicalizing(['name', 'price', 'category'], array_keys($data['errors']));
    }

    public function testWrongTypeKeepsTheSameFormat(): void
    {
        $this->client->loginUser($this->createAdmin());

        $data = $this->send('POST', self::URL, ['name' => 'Monitor', 'stockQuantity' => 'abc']);

        self::assertResponseStatusCodeSame(422);
        self::assertArrayHasKey('stockQuantity', $data['errors']);
    }

    public function testPatchChangesOnlySentFields(): void
    {
        $id = $this->createProduct('Keyboard', '750.00', 10);
        $this->client->loginUser($this->createAdmin());

        $this->send('PATCH', self::URL . "/$id", ['description' => 'Mechanical']);
        $product = $this->send('PATCH', self::URL . "/$id", ['price' => '700.00']);

        self::assertResponseStatusCodeSame(200);
        self::assertSame('700.00', $product['price']);
        self::assertSame('Mechanical', $product['description']);
    }

    public function testProductWithoutOrdersIsDeleted(): void
    {
        $id = $this->createProduct('Keyboard', '750.00', 10);
        $this->client->loginUser($this->createAdmin());

        $this->send('DELETE', self::URL . "/$id");

        self::assertResponseStatusCodeSame(204);
    }

    public function testOrderedProductIsDeactivated(): void
    {
        $id = $this->createProduct('Keyboard', '750.00', 10);
        $this->client->loginUser($this->createUser('ali@test.com'));
        $this->send('POST', '/api/cart/items', ['productId' => $id, 'quantity' => 1]);
        $this->send('POST', '/api/orders');
        self::assertResponseStatusCodeSame(201);

        $this->client->loginUser($this->createAdmin());
        $this->send('DELETE', self::URL . "/$id");

        self::assertResponseStatusCodeSame(200);
        self::assertEquals(0, $this->value('SELECT is_active FROM products WHERE id = ?', [$id]));
    }

    private function createAdmin(): User
    {
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $admin = new User();
        $admin->setFullName('Admin');
        $admin->setEmail('admin@test.com');
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setPassword($hasher->hashPassword($admin, 'secret123'));

        $this->em()->persist($admin);
        $this->em()->flush();
        $this->em()->clear();

        return $admin;
    }
}
