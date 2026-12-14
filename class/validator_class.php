<?php

class ValidatorClass
{
    private $errors = [];

    // Required field validation
    public function required($field, $value, $label = null)
    {
        $label = $label ?? ucfirst($field);

        if (
            $value === null ||
            (is_string($value) && trim($value) === '') ||
            is_array($value) ||
            is_object($value)
        ) {
            $this->addError(
                $field,
                $label . ' is required.'
            );
        }

        return $this;
    }

    // Email validation
    public function email($field, $value)
    {
        if (
            !is_string($value) ||
            !filter_var($value, FILTER_VALIDATE_EMAIL)
        ) {
            $this->addError(
                $field,
                'Enter a valid email address.'
            );
        }

        return $this;
    }

    // Minimum string length
    public function minLength($field, $value, $min)
    {
        if (
            !is_string($value) ||
            mb_strlen($value) < $min
        ) {
            $this->addError(
                $field,
                ucfirst($field) .
                ' must contain at least ' .
                $min . ' characters.'
            );
        }

        return $this;
    }

    // Maximum string length
    public function maxLength($field, $value, $max)
    {
        if (
            !is_string($value) ||
            mb_strlen($value) > $max
        ) {
            $this->addError(
                $field,
                ucfirst($field) .
                ' must not exceed ' .
                $max . ' characters.'
            );
        }

        return $this;
    }

    // Password validation
    public function password($field, $value)
    {
        if (
            !is_string($value) ||
            mb_strlen($value) < 8 ||
            strlen($value) > 72
        ) {
            $this->addError(
                $field,
                'Password must contain at least 8 characters
                 and must not exceed 72 bytes.'
            );
        }

        return $this;
    }

    // Confirm matching fields
    public function matches(
        $field,
        $value,
        $confirmation
    ) {
        if ($value !== $confirmation) {
            $this->addError(
                $field,
                'The values do not match.'
            );
        }

        return $this;
    }

    // Phone number validation
    public function phone($field, $value)
    {
        if (!is_string($value)) {
            $this->addError(
                $field,
                'Enter a valid phone number.'
            );

            return $this;
        }

        $phone = preg_replace('/[\s()-]/', '', $value);

        if (!preg_match('/^\+?[0-9]{9,15}$/', $phone)) {
            $this->addError(
                $field,
                'Enter a valid phone number.'
            );
        }

        return $this;
    }

    // Whole number validation
    public function integer(
        $field,
        $value,
        $min = null,
        $max = null
    ) {
        if (
            is_bool($value) ||
            (!is_string($value) && !is_int($value))
        ) {
            $this->addError(
                $field,
                'Enter a valid whole number.'
            );

            return $this;
        }

        $number = filter_var(
            $value,
            FILTER_VALIDATE_INT
        );

        if ($number === false) {
            $this->addError(
                $field,
                'Enter a valid whole number.'
            );

            return $this;
        }

        if ($min !== null && $number < $min) {
            $this->addError(
                $field,
                'The minimum allowed value is ' . $min . '.'
            );
        }

        if ($max !== null && $number > $max) {
            $this->addError(
                $field,
                'The maximum allowed value is ' . $max . '.'
            );
        }

        return $this;
    }

    // Monetary amount validation
    public function money($field, $value)
    {
        if (
            (!is_string($value) && !is_int($value)) ||
            !preg_match(
                '/^\d{1,10}(\.\d{1,2})?$/',
                (string) $value
            )
        ) {
            $this->addError(
                $field,
                'Enter a valid non-negative monetary amount.'
            );
        }

        return $this;
    }

    // Check allowed values
    public function allowed($field, $value, $options)
    {
        if (!in_array($value, $options, true)) {
            $this->addError(
                $field,
                'Invalid selection.'
            );
        }

        return $this;
    }

    // Date validation
    public function date($field, $value)
    {
        if (
            !is_string($value) ||
            !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)
        ) {
            $this->addError(
                $field,
                'Enter a valid date.'
            );

            return $this;
        }

        $date = DateTime::createFromFormat(
            '!Y-m-d',
            $value
        );

        if (
            !$date ||
            $date->format('Y-m-d') !== $value
        ) {
            $this->addError(
                $field,
                'Enter a valid date.'
            );
        }

        return $this;
    }

    // Prevent past appointment dates
    public function futureDate($field, $value)
    {
        $this->date($field, $value);

        if (isset($this->errors[$field])) {
            return $this;
        }

        if ($value < date('Y-m-d')) {
            $this->addError(
                $field,
                'The selected date cannot be in the past.'
            );
        }

        return $this;
    }

    // Time validation
    public function time($field, $value)
    {
        if (
            !is_string($value) ||
            !preg_match(
                '/^([01][0-9]|2[0-3]):[0-5][0-9]$/',
                $value
            )
        ) {
            $this->addError(
                $field,
                'Enter a valid time.'
            );
        }

        return $this;
    }

    // Validate HTTP or HTTPS URL
    public function url($field, $value)
    {
        if (
            !is_string($value) ||
            !filter_var($value, FILTER_VALIDATE_URL)
        ) {
            $this->addError(
                $field,
                'Enter a valid URL.'
            );

            return $this;
        }

        $scheme = strtolower(
            parse_url($value, PHP_URL_SCHEME) ?? ''
        );

        if (!in_array($scheme, ['http', 'https'], true)) {
            $this->addError(
                $field,
                'Only HTTP and HTTPS URLs are allowed.'
            );
        }

        return $this;
    }

    // Add a validation error
    public function addError($field, $message)
    {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = $message;
        }

        return $this;
    }

    // Check whether validation passed
    public function passes()
    {
        return empty($this->errors);
    }

    // Check whether validation failed
    public function fails()
    {
        return !$this->passes();
    }

    // Retrieve all errors
    public function errors()
    {
        return $this->errors;
    }

    // Retrieve an individual error
    public function error($field)
    {
        return $this->errors[$field] ?? null;
    }

    // Retrieve the first error
    public function firstError()
    {
        return reset($this->errors) ?: null;
    }

    // Clear previous validation errors
    public function reset()
    {
        $this->errors = [];

        return $this;
    }
}
