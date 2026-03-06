<?php

namespace App\Tests\Api;

use App\DataFixtures\UserFixtures;
use Doctrine\Common\Persistence\ObjectManager;
use Doctrine\Persistence\ObjectManager as PersistenceObjectManager;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class UserApiTest extends WebTestCase
{

    public function testLoginAndGetUsers(): void
    {
        $client = static::createClient();
        // purge database and load fixtures manually
        $em = $client->getContainer()->get('doctrine')->getManager();
        $purger = new \Doctrine\Common\DataFixtures\Purger\ORMPurger($em);
        $purger->purge();
        $loader = new \Doctrine\Common\DataFixtures\Loader();
        $loader->addFixture(new UserFixtures($client->getContainer()->get('security.password_hasher')));
        $executor = new \Doctrine\Common\DataFixtures\Executor\ORMExecutor($em, $purger);
        $executor->execute($loader->getFixtures());

        // attempt login
        $client->request('POST', '/api/login_check', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode([
            'email' => 'customer1@gmail.com',
            'password' => 'customer123'
        ]));

        $this->assertResponseIsSuccessful();
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('token', $data);

        $token = $data['token'];

        // fetch users list
        $client->request('GET', '/api/users', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer '.$token,
            'ACCEPT' => 'application/json',
        ]);

        $this->assertResponseIsSuccessful();
        $result = json_decode($client->getResponse()->getContent(), true);
        $this->assertIsArray($result);
        $this->assertNotEmpty($result);
        $this->assertArrayHasKey('id', $result[0]);
    }
}
