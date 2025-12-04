# Ticket Gateway Client API

[![CI](https://github.com/Heruvim6w/ticket-gateway-client/actions/workflows/ci.yml/badge.svg?branch=master)](https://github.com/Heruvim6w/ticket-gateway-client/actions/workflows/ci.yml)

A Laravel-based REST API client for ticket gateway systems. This application provides a thin client layer that can easily switch between different ticket gateway providers.

## Features

- ✅ REST API for managing shows and events
- ✅ Swagger/OpenAPI documentation
- ✅ Provider pattern for easy gateway switching
- ✅ Comprehensive test coverage with mocked gateway
- ✅ No database required

## Architecture

The application uses a **Provider Pattern** to abstract the ticket gateway implementation, making it easy to switch between different providers without changing the application code.

### Key Components

1. **TicketGatewayInterface** (`app/Contracts/TicketGatewayInterface.php`) - Defines the contract that all gateway providers must implement
2. **LeadbookProvider** (`app/Services/TicketGateway/Providers/LeadbookProvider.php`) - Current implementation for Leadbook gateway
3. **TicketGatewayServiceProvider** (`app/Providers/TicketGatewayServiceProvider.php`) - Service provider that resolves the correct gateway based on configuration
4. **Configuration** (`config/ticketgateway.php`) - Centralized configuration for all gateway providers

### Switching Providers

To switch to a different ticket gateway provider:

1. Create a new provider class implementing `TicketGatewayInterface`:
   ```php
   namespace App\Services\TicketGateway\Providers;
   
   use App\Contracts\TicketGatewayInterface;
   
   class NewProvider implements TicketGatewayInterface
   {
       // Implement all interface methods
   }
   ```

2. Add the provider configuration in `config/ticketgateway.php`:
   ```php
   'providers' => [
       'new_provider' => [
           'class' => \App\Services\TicketGateway\Providers\NewProvider::class,
           'base_url' => env('NEW_PROVIDER_BASE_URL', ''),
           'token' => env('NEW_PROVIDER_TOKEN', ''),
       ],
   ]
   ```

3. Update `.env` file:
   ```
   TICKET_GATEWAY_PROVIDER=new_provider
   NEW_PROVIDER_BASE_URL=https://api.newprovider.com
   NEW_PROVIDER_TOKEN=your_token_here
   ```

That's it! No code changes required in controllers or other parts of the application.

## Installation

1. Clone the repository
2. Install dependencies:
   ```bash
   composer install
   ```

3. Copy `.env.example` to `.env` or ensure `.env` has the following configuration:
   ```
   TICKET_GATEWAY_PROVIDER=leadbook
   LEADBOOK_BASE_URL=GAYTEWAY_API_URL_HERE
   LEADBOOK_TOKEN=GAYTEWAY_API_TOKEN_HERE
   ```

4. Generate application key (if not already done):
   ```bash
   php artisan key:generate
   ```

5. Generate Swagger documentation:
   ```bash
   php artisan l5-swagger:generate
   ```

## Running the Application

Start the development server:

```bash
php artisan serve
```

The application will be available at `http://localhost:8000`

## API Endpoints

### Shows

- **GET** `/api/shows` - Get list of all shows
- **GET** `/api/shows/{id}` - Get show details with events

### Events

- **GET** `/api/events/{id}` - Get event details with venue layout
- **POST** `/api/events/{id}/reserve` - Reserve places for an event
  - Request body:
    ```json
    {
      "name": "John Doe",
      "places": [1, 2, 3]
    }
    ```

## API Documentation

Swagger/OpenAPI documentation is available at:

```
http://localhost:8000/api/documentation
```

You can explore all endpoints, view request/response schemas, and test the API directly from the browser.

## Testing

Run all tests:

```bash
php artisan test
```

Run specific test:

```bash
php artisan test --filter ShowControllerTest
```

### Test Coverage

The application includes comprehensive tests with mocked gateway:

- ✅ Getting list of shows
- ✅ Getting show details with events
- ✅ Handling 404 errors
- ✅ Handling gateway exceptions

Tests use **Mockery** to mock the `TicketGatewayInterface`, ensuring tests run without making real API calls.


## Requirements

- PHP 8.2+
- Composer
- Laravel 12.x
