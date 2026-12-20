<?php

namespace App\DataFixtures;

use App\Entity\Category;
use App\Entity\Product;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private UserPasswordHasherInterface $hasher,
        private string $adminEmail,
        private string $adminPassword,
    ) {}

    public function load(ObjectManager $manager): void
    {
        // 1. Admin
        $admin = new User();
        $admin->setFullName('Admin');
        $admin->setEmail($this->adminEmail);
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setPassword($this->hasher->hashPassword($admin, $this->adminPassword));
        $manager->persist($admin);

        // 2. A normal customer, for testing
        $customer = new User();
        $customer->setFullName('Test Customer');
        $customer->setEmail('customer@gmail.com');
        $customer->setPassword($this->hasher->hashPassword($customer, 'Customer123'));
        $manager->persist($customer);

        // 3. Categories
        $electronics = new Category();
        $electronics->setName('Electronics');
        $electronics->setDescription('Keyboards, mice, headphones');
        $manager->persist($electronics);

        $books = new Category();
        $books->setName('Books');
        $manager->persist($books);

        // 4. Products
        $products = [
            ['Keyboard', '750.00', 10, $electronics],
            ['Mouse', '300.00', 25, $electronics],
            ['Headphones', '1200.00', 0, $electronics],   // out of stock, for testing
            ['Novel', '120.00', 40, $books],
        ];

        foreach ($products as [$name, $price, $stock, $category]) {
            $product = new Product();
            $product->setName($name);
            $product->setPrice($price);
            $product->setStockQuantity($stock);
            $product->setIsActive(true);
            $product->setCategory($category);
            $manager->persist($product);
        }

        // 5. Save everything in one go
        $manager->flush();
    }
}
