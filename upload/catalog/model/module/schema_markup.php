<?php
namespace Opencart\Catalog\Model\Extension\SchemaMarkup\Module;

class SchemaMarkup extends \Opencart\System\Engine\Model {
public function getData(): array {
    
    $data = [];

    $query = $this->db->query("SELECT `setting_key`, `setting_value` FROM `" . DB_PREFIX . "schema_markup`");

    if ($query->num_rows) {
        foreach ($query->rows as $row) {
            $data[$row['setting_key']] = $row['setting_value'];
        }

    
        return $data;
    }

    $results = $this->db->query("SELECT `key`, `value` FROM `" . DB_PREFIX . "setting` WHERE `key` LIKE 'schema_%'");
    foreach ($results->rows as $row) {
        $data[$row['key']] = $row['value'];
    }

    
    return $data;
}
}