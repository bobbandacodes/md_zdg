# ZDG Mothers Day Application System

A comprehensive web application for managing Mothers Day applications across ZAMBEZI DIAMOND Group companies.

## Features

- **Employee Portal**: Registration and application submission
- **HR Dashboard**: Application management and approval
- **Multi-Company Support**: Separate management for ZDG, ZDL, ZDC, IBS, and Blu Reef
- **Role-Based Access**: HR, HR Officer, Auditor, and Read-only roles
- **Print/PDF Reports**: Generate reports for individual employees or companies

## Installation

1. Set up XAMPP with MySQL
2. Run `install.php` to create database and set up admin account
3. Access HR login: `/hr/login.php`
   - Username: `hr@zdg`
   - Password: `md@zdg123`

## Employee Access

Employees register individually using:
- NRC Number or Employee Number
- Self-created password (minimum 6 characters)

## Tech Stack

- **Backend**: PHP with MySQLi
- **Frontend**: HTML5, CSS3, JavaScript
- **Database**: MySQL
- **Authentication**: Session-based with CSRF protection

## Copyright

Copyright ZDG Media Team
