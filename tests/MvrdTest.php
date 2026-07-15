<?php

namespace Unicodeveloper\Mvrd\Tests;

use GuzzleHttp\Client;
use GuzzleHttp\Cookie\CookieJar;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Unicodeveloper\Mvrd\Exceptions\InvalidPlateNumberException;
use Unicodeveloper\Mvrd\Exceptions\VerificationFailedException;
use Unicodeveloper\Mvrd\Mvrd;

class MvrdTest extends TestCase
{
    private function buildValidFormHtml(): string
    {
        return <<<HTML
<!DOCTYPE html>
<html>
<body>
<form action="/VehicleManagement/VerifyPlateNo" method="post">
    <input type="text" name="plateNumber" />
    <input name="__RequestVerificationToken" type="hidden" value="TEST_CSRF_TOKEN_123" />
</form>
</body>
</html>
HTML;
    }

    private function buildValidResultHtml(): string
    {
        return <<<HTML
<!DOCTYPE html>
<html>
<body>
<div class="panel panel-heading">Valid and assigned to the vehicle details below</div>
<table class="table table-responsive" id="print">
    <tr>
        <td>Vehicle Make</td>
        <td><span>Toyota  Corolla</span></td>
    </tr>
    <tr>
        <td>Vehicle Color</td>
        <td><span>Red</span></td>
    </tr>
</table>
</body>
</html>
HTML;
    }

    private function buildInvalidPlateHtml(): string
    {
        return <<<HTML
<!DOCTYPE html>
<html>
<body>
<form action="/VehicleManagement/VerifyPlateNo" method="post">
    <input name="__RequestVerificationToken" type="hidden" value="TOKEN" />
</form>
<script>
showAlert('error', 'Validation failed', 'Invalid number plate', '')
</script>
</body>
</html>
HTML;
    }

    private function buildNoDataHtml(): string
    {
        return <<<HTML
<!DOCTYPE html>
<html>
<body>
<form action="/VehicleManagement/VerifyPlateNo" method="post">
    <input name="__RequestVerificationToken" type="hidden" value="TOKEN" />
</form>
</body>
</html>
HTML;
    }

    private function createMvrdWithMock(array $responses): Mvrd
    {
        $mock = new MockHandler($responses);
        $handler = HandlerStack::create($mock);
        $client = new Client(['handler' => $handler]);

        $mvrd = new Mvrd('TEST-123');

        $reflection = new \ReflectionClass($mvrd);
        $prop = $reflection->getProperty('client');
        $prop->setValue($mvrd, $client);

        return $mvrd;
    }

    public function test_constructor_throws_on_empty_plate(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('valid plate number');

        new Mvrd('');
    }

    public function test_constructor_throws_on_whitespace_plate(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Mvrd('   ');
    }

    public function test_getData_returns_vehicle_details(): void
    {
        $mvrd = $this->createMvrdWithMock([
            new Response(200, [], $this->buildValidFormHtml()),
            new Response(200, [], $this->buildValidResultHtml()),
        ]);

        $data = $mvrd->getData();

        $this->assertIsArray($data);
        $this->assertArrayHasKey('Vehicle Make', $data);
        $this->assertArrayHasKey('Vehicle Color', $data);
        $this->assertEquals('Toyota  Corolla', $data['Vehicle Make']);
        $this->assertEquals('Red', $data['Vehicle Color']);
    }

    public function test_getData_throws_on_invalid_plate(): void
    {
        $mvrd = $this->createMvrdWithMock([
            new Response(200, [], $this->buildValidFormHtml()),
            new Response(200, [], $this->buildInvalidPlateHtml()),
        ]);

        $this->expectException(InvalidPlateNumberException::class);

        $mvrd->getData();
    }

    public function test_getData_throws_on_unexpected_response(): void
    {
        $mvrd = $this->createMvrdWithMock([
            new Response(200, [], $this->buildValidFormHtml()),
            new Response(200, [], '<html><body>Something went wrong</body></html>'),
        ]);

        $this->expectException(VerificationFailedException::class);
        $this->expectExceptionMessage('Unexpected response');

        $mvrd->getData();
    }

    public function test_getData_throws_when_no_table_found(): void
    {
        $mvrd = $this->createMvrdWithMock([
            new Response(200, [], $this->buildValidFormHtml()),
            new Response(200, [], $this->buildNoDataHtml()),
        ]);

        $this->expectException(VerificationFailedException::class);

        $mvrd->getData();
    }

    public function test_getData_throws_on_missing_csrf_token(): void
    {
        $noTokenHtml = '<html><body><form><input type="hidden" name="other" value="x" /></form></body></html>';

        $mvrd = $this->createMvrdWithMock([
            new Response(200, [], $noTokenHtml),
        ]);

        $this->expectException(VerificationFailedException::class);
        $this->expectExceptionMessage('CSRF token');

        $mvrd->getData();
    }

    public function test_getData_handles_multiple_fields(): void
    {
        $html = <<<HTML
<!DOCTYPE html>
<html>
<body>
<div class="panel panel-heading">Valid and assigned to the vehicle details below</div>
<table class="table table-responsive" id="print">
    <tr>
        <td>Vehicle Make</td>
        <td><span>Honda  CR-V</span></td>
    </tr>
    <tr>
        <td>Vehicle Color</td>
        <td><span>Black</span></td>
    </tr>
</table>
</body>
</html>
HTML;

        $mvrd = $this->createMvrdWithMock([
            new Response(200, [], $this->buildValidFormHtml()),
            new Response(200, [], $html),
        ]);

        $data = $mvrd->getData();

        $this->assertEquals('Honda  CR-V', $data['Vehicle Make']);
        $this->assertEquals('Black', $data['Vehicle Color']);
    }
}
