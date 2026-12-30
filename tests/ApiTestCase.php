<?php

namespace App\Tests;

use App\Entity\Cart;
use App\Entity\CartItem;
use App\Entity\Category;
use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\Product;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

abstract class ApiTestCase extends WebTestCase
{
    protected KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();

        // Start every test with empty tables
        foreach ([OrderItem::class, Order::class, CartItem::class, Cart::class, Product::class, Category::class, User::class] as $class) {
            $this->em()->createQuery("DELETE FROM $class e")->execute();
        }
    }

    protected function em(): EntityManagerInterface
    {
        return static::getContainer()->get(EntityManagerInterface::class);
    }

    protected function createUser(string $email): User
    {
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user = new User();
        $user->setFullName('Test User');
        $user->setEmail($email);
        $user->setPassword($hasher->hashPassword($user, 'secret123'));

        $this->em()->persist($user);
        $this->em()->flush();
        $this->em()->clear();

        return $user;
    }

    protected function createProduct(string $name, string $price, int $stock): int
    {
        $category = new Category();
        $category->setName("Category for $name");

        $product = new Product();
        $product->setName($name);
        $product->setPrice($price);
        $product->setStockQuantity($stock);
        $product->setIsActive(true);
        $product->setCategory($category);

        $this->em()->persist($category);
        $this->em()->persist($product);
        $this->em()->flush();
        $this->em()->clear();

        return $product->getId();
    }

    /** Sends a JSON request and returns the decoded answer */
    protected function send(string $method, string $url, array $body = []): array
    {
        $this->client->jsonRequest($method, $url, $body);

        return json_decode($this->client->getResponse()->getContent(), true) ?? [];
    }

    /** Reads one value straight from the database */
    protected function value(string $sql, array $params = []): mixed
    {
        return $this->em()->getConnection()->fetchOne($sql, $params);
    }

    protected function createAdmin(): User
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
