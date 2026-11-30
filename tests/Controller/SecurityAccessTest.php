<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class SecurityAccessTest extends WebTestCase
{
    public function testAdminRedirectsVisitorToLogin(): void
    {
        $client = static::createClient();
        $client->request('GET', '/admin');

        $this->assertResponseRedirects('/login');
    }

    public function testPatientAppointmentsRedirectsVisitorToLogin(): void
    {
        $client = static::createClient();
        $client->request('GET', '/patient/rendez-vous');

        $this->assertResponseRedirects('/login');
    }

    public function testPatientDocumentsRedirectsVisitorToLogin(): void
    {
        $client = static::createClient();
        $client->request('GET', '/patient/documents');

        $this->assertResponseRedirects('/login');
    }
}