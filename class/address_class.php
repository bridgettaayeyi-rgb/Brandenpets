<?php
/*
 * Contribution declaration
 *
 * My contribution to the idea and the project:
 * I specified that customers should be able to add, edit and delete their delivery addresses, so
 * that they can keep their details up to date and choose where each order is sent without
 * contacting the shop for help.
 *
 * Code structure and execution:
 * I designed the model to list and write addresses using prepared statements, so that user input
 * is never placed directly into the SQL and the code is protected against SQL injection. I made
 * it validate lengths and the phone format before saving, so that incomplete or malformed
 * addresses are rejected and delivery details stay usable. I made updates and deletes include
 * both the address ID and the customer ID, so that a submitted ID cannot be used to modify or
 * remove an address owned by another customer, even if someone edits the request to guess a
 * different ID.
 *
 * AI assistance:
 * I used AI to implement the address validation and the database operations scoped to the
 * signed-in customer, so that every read and write is limited to the logged-in customer's own
 * addresses and the validation rules are applied consistently each time an address is saved.
 */

class AddressClass extends BaseClass
{
    public function getByUser($userId)
    {
        return $this->fetchAll(
            'SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC',
            'i',
            [$userId]
        );
    }

    public function save($userId, $id, $data)
    {
        $fields = [
            'recipient_name' => 150,
            'phone' => 30,
            'address_line' => 255,
            'city' => 100,
            'region' => 100,
            'digital_address' => 30
        ];
        $values = [];
        foreach ($fields as $field => $limit) {
            $value = trim($data[$field] ?? '');
            if (mb_strlen($value) > $limit || (count($values) < 4 && $value === '')) {
                throw new InvalidArgumentException('Complete the required address fields.');
            }
            $values[] = $value;
        }

        $values[1] = preg_replace('/[\s()-]+/', '', $values[1]);
        if (!preg_match('/^\+?[0-9]{9,15}$/D', $values[1])) {
            throw new InvalidArgumentException('Enter a valid recipient phone number.');
        }

        if ($id === null) {
            $this->insert(
                'INSERT INTO addresses
                    (recipient_name, phone, address_line, city, region, digital_address, user_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                'ssssssi',
                [...$values, $userId]
            );
            return;
        }

        if (!$this->fetchOne('SELECT id FROM addresses WHERE id = ? AND user_id = ?', 'ii', [$id, $userId])) {
            throw new InvalidArgumentException('Address unavailable.');
        }

        $this->modify(
            'UPDATE addresses SET recipient_name = ?, phone = ?, address_line = ?, city = ?,
                    region = ?, digital_address = ? WHERE id = ? AND user_id = ?',
            'ssssssii',
            [...$values, $id, $userId]
        );
    }

    public function deleteForUser($userId, $id)
    {
        return $this->modify('DELETE FROM addresses WHERE id = ? AND user_id = ?', 'ii', [$id, $userId]) === 1;
    }
}
