# Courier Management System Backend

## Project Description

This project provides the backend server implementation for a Courier Management System. It includes modules for Admin, Agent, and User (Customer) roles with secure authentication, shipment tracking, courier management, SMS logging, and report generation capabilities.

The backend is implemented in PHP using a modular MVC structure, PDO for database interaction, and robust security practices including prepared statements, password hashing, and session-based authentication.

## Features

- Admin module: Manage couriers, agents, customers, SMS logs, and generate reports.
- Agent module: Manage assigned courier shipments, update shipment status, send SMS notifications, and view branch reports.
- User module: Customer registration, login, shipment tracking, and printing shipment details.
- Secure database connection using environment variables.
- Input validation and error handling.
- RESTful-like API endpoints.
- PHPUnit test coverage for controllers and models.

## Prerequisites

- PHP 8.0 or higher with PDO MySQL extension enabled.
- MySQL or compatible database server.
- Composer (https://getcomposer.org/) for dependency management.
- Web server (Apache or Nginx) configured to serve PHP files.
- HTTPS recommended for secure connections.


