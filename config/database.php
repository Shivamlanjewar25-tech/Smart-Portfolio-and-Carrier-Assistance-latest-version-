<?php

// ---------------------------------------------------------
// DATABASE CONNECTION FILE
// ---------------------------------------------------------
// This file connects our PHP application to MySQL/MariaDB.
// We will include this file whenever we need to work
// with our smartportfolio database.
// ---------------------------------------------------------


// Database server address.
// Because we are using XAMPP on our own computer,
// the database server is running on localhost.
$host = "localhost";


// Database username.
// In our XAMPP installation, the default username is root.
$username = "root";


// Database password.
// XAMPP commonly has an empty password for the root user
// in a local development environment.
$password = "shiva";


// Name of the database we created in phpMyAdmin.
$database = "smartportfolio";


// ---------------------------------------------------------
// CREATE DATABASE CONNECTION
// ---------------------------------------------------------
// mysqli is a PHP extension used to communicate with
// MySQL/MariaDB databases.
// ---------------------------------------------------------

$conn = new mysqli(
    $host,
    $username,
    $password,
    $database
);


// ---------------------------------------------------------
// CHECK DATABASE CONNECTION
// ---------------------------------------------------------
// If there is a problem connecting to the database,
// $conn->connect_error will contain the error message.
// ---------------------------------------------------------

if ($conn->connect_error) {

    // Stop the PHP program and display the error.
    die("Database connection failed: " . $conn->connect_error);
}


// ---------------------------------------------------------
// SET CHARACTER ENCODING
// ---------------------------------------------------------
// utf8mb4 allows our database to properly handle
// different languages and special characters.
// ---------------------------------------------------------

$conn->set_charset("utf8mb4");


// If we reach this point, the database connection
// was successful.
?>