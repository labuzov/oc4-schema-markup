<?php
namespace Opencart\Admin\Controller\Extension\SchemaMarkup\Module;

class SchemaMarkup extends \Opencart\System\Engine\Controller {
    private array $error = [];

    public function index(): void {
        $this->load->language('extension/schema_markup/module/schema_markup');
        $this->document->setTitle($this->language->get('heading_title'));

        $this->load->model('setting/setting'); // <-- Needed for the fix
        $this->load->model('extension/schema_markup/module/schema_markup');

        if ($this->request->server['REQUEST_METHOD'] == 'POST' && $this->validate()) {
            
            $this->model_extension_schema_markup_module_schema_markup->saveData($this->request->post);

            $module_status = $this->request->post['schema_markup_status'] ?? 0;
            
            $this->model_setting_setting->editSetting('module_schema_markup', ['module_schema_markup_status' => $module_status]);

            $this->session->data['success'] = $this->language->get('text_success');
            $this->response->redirect($this->url->link('extension/schema_markup/module/schema_markup', 'user_token=' . $this->session->data['user_token']));
            return;
        }

        $data['action'] = $this->url->link('extension/schema_markup/module/schema_markup', 'user_token=' . $this->session->data['user_token']);
        $data['cancel'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module');

        $keys = [
            'schema_markup_status',
            'schema_org_name', 'schema_org_email', 'schema_org_phone',
            'schema_org_street', 'schema_org_locality', 'schema_org_region',
            'schema_org_postcode', 'schema_org_country', 'schema_org_founding',
            'schema_org_founder', 'schema_org_logo', 
            'schema_org_facebook', 'schema_org_instagram', 'schema_org_x', 'schema_org_bluesky',
            'schema_org_twitter_handle', 
            'schema_org_sameas_extra',
            'schema_cp_email', 'schema_cp_phone', 
            'schema_cp_area_served', 'schema_cp_available_language',
            'schema_site_name', 'schema_site_url', 'schema_site_lang',
            'schema_site_desc', 'schema_site_search', 'schema_site_breadcrumbs',
            'schema_site_enable_og',
            'schema_site_enable_twitter',
            'schema_product_enable', 'schema_product_rating', 'schema_product_reviews'
        ];

        $settings = $this->model_extension_schema_markup_module_schema_markup->getData();
        foreach ($keys as $key) {
            $value = $settings[$key] ?? '';
            
            if (in_array($key, ['schema_site_enable_og', 'schema_site_enable_twitter'])) {
                 $value = ($value === '') ? '1' : $value;
            }
            
            $data[$key] = $this->request->post[$key] ?? $value;
        }

        $data['error_warning'] = $this->error['warning'] ?? '';
        $data['success'] = $this->session->data['success'] ?? '';
        unset($this->session->data['success']);

        $data['header'] = $this->load->controller('common/header');
        $data['column_left'] = $this->load->controller('common/column_left');
        $data['footer'] = $this->load->controller('common/footer');

        $this->response->setOutput($this->load->view('extension/schema_markup/module/schema_markup', $data));
    }

    protected function validate(): bool {
        if (!$this->user->hasPermission('modify', 'extension/schema_markup/module/schema_markup')) {
            $this->error['warning'] = $this->language->get('error_permission');
        }
        return !$this->error;
    }

    public function install(): void {
        $this->load->model('extension/schema_markup/module/schema_markup');
        $this->model_extension_schema_markup_module_schema_markup->createTable();

        $this->load->model('setting/event');

        $events = [
            [
                'code'        => 'schema_markup_header_after',
                'description' => 'Schema Markup: Inject Head Tags',
                'trigger'     => 'catalog/view/common/header/after',
                'action'      => 'extension/schema_markup/event/schema_markup.headerAfter',
                'status'      => true,
                'sort_order'  => 0
            ],
            [
                'code'        => 'schema_markup_product_after',
                'description' => 'Schema Markup: Inject Product JSON-LD',
                'trigger'     => 'catalog/view/product/product/after',
                'action'      => 'extension/schema_markup/event/schema_markup.productAfter',
                'status'      => true,
                'sort_order'  => 0
            ],
            [
                'code'        => 'schema_markup_category_after',
                'description' => 'Schema Markup: Inject Category Breadcrumbs',
                'trigger'     => 'catalog/view/product/category/after',
                'action'      => 'extension/schema_markup/event/schema_markup.categoryAfter',
                'status'      => true,
                'sort_order'  => 0
            ]
        ];

        foreach ($events as $event) {
            $this->model_setting_event->deleteEventByCode($event['code']);
            $this->model_setting_event->addEvent($event);
        }
    }

    public function uninstall(): void {
        $this->load->model('extension/schema_markup/module/schema_markup');
        $this->model_extension_schema_markup_module_schema_markup->dropTable();

        $this->load->model('setting/event');
        $this->model_setting_event->deleteEventByCode('schema_markup_header_after');
        $this->model_setting_event->deleteEventByCode('schema_markup_product_after');
        $this->model_setting_event->deleteEventByCode('schema_markup_category_after');
    }
}