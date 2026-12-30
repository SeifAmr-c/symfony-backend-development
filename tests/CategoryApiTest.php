<?php

namespace App\Tests;

class CategoryApiTest extends ApiTestCase
{
    private const URL = '/administration/categories';

    public function testWrongTypeIsRejected(): void
    {
        $this->client->loginUser($this->createAdmin());

        $data = $this->send('POST', self::URL, ['name' => ['x']]);

        self::assertResponseStatusCodeSame(422);
        self::assertArrayHasKey('name', $data['errors']);
    }

    public function testCategoryWithProductsCannotBeDeleted(): void
    {
        $this->createProduct('Keyboard', '750.00', 10);
        $id = $this->value('SELECT id FROM categories');
        $this->client->loginUser($this->createAdmin());

        $this->send('DELETE', self::URL . "/$id");

        self::assertResponseStatusCodeSame(409);
    }
}
