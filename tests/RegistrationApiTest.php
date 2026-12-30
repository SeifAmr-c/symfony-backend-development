<?php

namespace App\Tests;

class RegistrationApiTest extends ApiTestCase
{
    public function testWrongTypesAreRejected(): void
    {
        $data = $this->send('POST', '/api/register', [
            'fullName' => ['x'], 'email' => ['y'], 'password' => 'secret123',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertEqualsCanonicalizing(['fullName', 'email'], array_keys($data['errors']));
    }

    public function testAllErrorsAreReturnedTogether(): void
    {
        $this->createUser('ali@test.com');

        $data = $this->send('POST', '/api/register', ['email' => 'ali@test.com', 'password' => 'x']);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(['This email is already registered.'], $data['errors']['email']);
        self::assertEqualsCanonicalizing(['fullName', 'email', 'password'], array_keys($data['errors']));
    }
}
