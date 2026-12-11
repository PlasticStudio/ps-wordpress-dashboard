<?php

defined('ABSPATH') || exit;

/**
 * A panel supplies plain-text rows, column definitions, and a tri-state `passes`
 * value (true, false, or null). Rendering and issue counts use the same rows.
 */
final class PS_Dashboard_Panel
{
    private $definition;
    private $rows;

    public function __construct(array $definition)
    {
        if (empty($definition['title']) || !is_callable($definition['rows'] ?? null)) {
            throw new InvalidArgumentException('Panels require a title and a callable rows provider.');
        }
        $this->definition = $definition + [
            'description' => '',
            'capability' => 'manage_options',
            'columns' => [
                'name' => __('Check', 'ps-dashboard'),
                'details' => __('Details', 'ps-dashboard'),
            ],
            'empty_message' => __('No results to display.', 'ps-dashboard'),
            'success_message' => '',
            'failures_only' => false,
        ];
        // Every panel uses the same result column and status styling.
        $this->definition['columns']['result'] = __('Result', 'ps-dashboard');
    }

    public function can_view()
    {
        return current_user_can($this->definition['capability']);
    }

    public function get_rows()
    {
        if ($this->rows === null) {
            $this->rows = array_map(function ($row) {
                $row += ['passes' => null];
                $row['result'] = $row['result'] ?? ($row['passes'] === null
                    ? __('Unknown', 'ps-dashboard')
                    : ($row['passes'] ? __('Pass', 'ps-dashboard') : __('Issue', 'ps-dashboard')));
                return $row;
            }, call_user_func($this->definition['rows']));
        }
        return $this->rows;
    }

    public function get_issue_count()
    {
        return count($this->get_failures());
    }

    public function get_title()
    {
        return $this->definition['title'];
    }

    public function get_failures()
    {
        return $this->can_view() ? array_values(array_filter($this->get_rows(), function ($row) {
            return $row['passes'] === false;
        })) : [];
    }

    public function get_failure_details(array $row)
    {
        if (!empty($row['details'])) {
            return $row['details'];
        }
        $details = [];
        foreach ($this->definition['columns'] as $key => $column) {
            if (in_array($key, ['name', 'result'], true) || !isset($row[$key]) || $row[$key] === '') {
                continue;
            }
            $label = is_array($column) ? $column['label'] : $column;
            $details[] = $label . ': ' . $row[$key];
        }
        return implode('; ', $details);
    }

    public function render()
    {
        if (!$this->can_view()) {
            return;
        }
        $rows = $this->get_rows();
        $failures = $this->get_failures();
        $show_success = $this->definition['success_message'] !== '' && !$failures;
        if ($this->definition['failures_only']) {
            $rows = $failures;
        }
        $columns = $this->definition['columns'];
        ?>
        <section class="ps-dashboard-panel">
            <h2><?php echo esc_html($this->definition['title']); ?></h2>
            <?php if ($this->definition['description'] !== '') : ?>
                <p><?php echo esc_html($this->definition['description']); ?></p>
            <?php endif; ?>
            <?php if ($show_success) : ?>
                <p class="ps-dashboard-pass"><?php echo esc_html($this->definition['success_message']); ?></p>
            <?php else : ?>
            <table class="widefat striped">
                <thead>
                    <tr>
                        <?php foreach ($columns as $column) : ?>
                            <th scope="col"><?php echo esc_html(is_array($column) ? $column['label'] : $column); ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$rows) : ?>
                        <tr><td colspan="<?php echo count($columns); ?>"><?php echo esc_html($this->definition['empty_message']); ?></td></tr>
                    <?php endif; ?>
                    <?php foreach ($rows as $row) : ?>
                        <tr<?php if ($row['passes'] === false) : ?> class="ps-dashboard-panel--fail"<?php endif; ?>>
                            <?php $first = true; ?>
                            <?php foreach ($columns as $key => $column) : ?>
                                <?php
                                $column = is_array($column) ? $column : ['label' => $column];
                                $value = $row[$key] ?? '';
                                $value = $value === '' ? ($column['empty'] ?? '—') : $value;
                                ?>
                                <?php if ($first) : ?><th scope="row"><?php else : ?><td><?php endif; ?>
                                    <?php if ($key === 'result') : ?>
                                        <span class="<?php echo $row['passes'] === null ? '' : ($row['passes'] ? 'ps-dashboard-pass' : 'ps-dashboard-fail'); ?>"><?php echo esc_html($value); ?></span>
                                    <?php elseif (!empty($column['code'])) : ?>
                                        <code><?php echo esc_html($value); ?></code>
                                    <?php else : ?>
                                        <?php echo esc_html($value); ?>
                                    <?php endif; ?>
                                    <?php if ($first && !empty($row['name_detail'])) : ?>
                                        <br><code><?php echo esc_html($row['name_detail']); ?></code>
                                    <?php endif; ?>
                                <?php if ($first) : ?></th><?php else : ?></td><?php endif; ?>
                                <?php $first = false; ?>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </section>
        <?php
    }
}

/** Register a panel definition and return its shared renderer. */
function ps_dashboard_register_panel($id, array $definition)
{
    global $ps_dashboard_panels;
    $panel = new PS_Dashboard_Panel($definition);
    $ps_dashboard_panels[$id] = $panel;
    return $panel;
}
