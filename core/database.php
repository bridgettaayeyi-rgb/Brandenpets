<?php
/*
 * Contribution declaration
 *
 * My contribution to the idea and the project:
 * I selected the MySQL-compatible database setup and imported the clean schema on alwaysdata,
 * so that the hosted site would start from a known, consistent database structure instead of
 * leftover test data from local development.
 *
 * Code structure and execution:
 * I wrote this class to create one shared mysqli connection, so that the whole application reuses
 * a single connection instead of opening a new one in every file. I enabled strict error
 * reporting so that database problems surface immediately as exceptions rather than failing
 * silently and corrupting data. I made the host, port, optional socket and credentials come from
 * the configuration, so that the same code connects to XAMPP locally and to alwaysdata after
 * deployment without any edits. I set the character set to utf8mb4 so that the application
 * handles Unicode consistently, including names, symbols and emoji, without garbled text.
 *
 * AI assistance:
 * I used AI to update the shared connection so that it accepts host, port and socket settings,
 * which lets it work across different hosting setups. I also used it to limit database error
 * details in the logs, so that sensitive information such as credentials or query structure is
 * not exposed if the logs are viewed by someone else.
 *
 * Source comparison:
 * Approximately 65% of this file is my own work and 35% was done with AI assistance. The
 * database choice, schema import and overall connection design are mine, while the AI
 * contributed the host, port and socket handling and the reduced error detail in the logs.
 */

require_once __DIR__ . '/config.php';

class Database
{
    private static $connection = null;

    public static function connect()
    {
        if (self::$connection === null) {

            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

            try {
                self::$connection = new mysqli(
                    DB_HOST,
                    DB_USER,
                    DB_PASS,
                    DB_NAME,
                    DB_PORT,
                    DB_SOCKET
                );

                self::$connection->set_charset(DB_CHARSET);

            } catch (mysqli_sql_exception $e) {
                error_log('Database connection failed (' . $e->getCode() . ').');

                throw new RuntimeException(
                    'Database connection failed.'
                );
            }
        }

        return self::$connection;
    }
}
