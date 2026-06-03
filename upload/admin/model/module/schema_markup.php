<?php
namespace Opencart\Admin\Model\Extension\SchemaMarkup\Module;

class SchemaMarkup extends \Opencart\System\Engine\Model {


    public function createTable(): void {
        $this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "schema_markup` (
            `setting_key` VARCHAR(255) NOT NULL,
            `setting_value` TEXT NOT NULL,
            PRIMARY KEY (`setting_key`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    }

    public function dropTable(): void {
        $this->db->query("DROP TABLE IF EXISTS `" . DB_PREFIX . "schema_markup`");
    }

    public function saveData(array $data): void {
       
        $this->createTable();
       
        $this->db->query("TRUNCATE TABLE `" . DB_PREFIX . "schema_markup`");
        foreach ($data as $key => $value) {
       
            if (is_bool($value)) {
                $value = $value ? '1' : '0';
            }
            $this->db->query("INSERT INTO `" . DB_PREFIX . "schema_markup` SET `setting_key` = '" . $this->db->escape($key) . "', `setting_value` = '" . $this->db->escape((string)$value) . "'");
        }
    }
    public function getData(): array {
        $this->createTable();
        $result = [];
        $query = $this->db->query("SELECT `setting_key`, `setting_value` FROM `" . DB_PREFIX . "schema_markup`");
        foreach ($query->rows as $row) {
            $result[$row['setting_key']] = $row['setting_value'];
        }
        return $result;
    }

    public function saveSettings(array $data): void {
        $this->load->model('setting/setting');
        $this->model_setting_setting->editSetting('schema_markup', $data);
    }

    public function getSettings(): array {
        $this->load->model('setting/setting');
        return $this->model_setting_setting->getSetting('schema_markup');
    }
}
