<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSignalIngestionTables extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type' => 'INT',
                'auto_increment' => true,
            ],
            'run_type' => [
                'type' => 'ENUM',
                'constraint' => ['daily', 'weekly'],
                'default' => 'daily',
            ],
            'period_start' => [
                'type' => 'DATE',
            ],
            'period_end' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'status' => [
                'type' => 'ENUM',
                'constraint' => ['running', 'done', 'error'],
                'default' => 'running',
            ],
            'sources_count' => [
                'type' => 'SMALLINT',
                'default' => 0,
            ],
            'signals_count' => [
                'type' => 'INT',
                'default' => 0,
            ],
            'prompt' => [
                'type' => 'LONGTEXT',
                'null' => true,
            ],
            'summary' => [
                'type' => 'LONGTEXT',
                'null' => true,
            ],
            'raw_llm_output' => [
                'type' => 'LONGTEXT',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('run_type');
        $this->forge->addKey('period_start');
        $this->forge->createTable('news_signal_runs');

        $this->forge->addField([
            'id' => [
                'type' => 'BIGINT',
                'auto_increment' => true,
                'null' => false,
            ],
            'run_id' => [
                'type' => 'INT',
                'null' => true,
            ],
            'source_key' => [
                'type' => 'VARCHAR',
                'constraint' => 60,
            ],
            'source_name' => [
                'type' => 'VARCHAR',
                'constraint' => 120,
            ],
            'headline_title' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
            ],
            'headline_url' => [
                'type' => 'VARCHAR',
                'constraint' => 600,
            ],
            'headline_date' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'collected_on' => [
                'type' => 'DATE',
            ],
            'status' => [
                'type' => 'ENUM',
                'constraint' => ['captured', 'archived'],
                'default' => 'captured',
            ],
            'relevance_score' => [
                'type' => 'TINYINT',
                'default' => 0,
            ],
            'raw_data' => [
                'type' => 'LONGTEXT',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('run_id');
        $this->forge->addKey('source_key');
        $this->forge->addKey('collected_on');
        $this->forge->addUniqueKey('headline_url');
        $this->forge->createTable('news_signals');
    }

    public function down()
    {
        $this->forge->dropTable('news_signals');
        $this->forge->dropTable('news_signal_runs');
    }
}
