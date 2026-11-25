<?php

namespace Hostinger\Reach\Repositories;

use wpdb;

if ( ! defined( 'ABSPATH' ) ) {
    die;
}

class StoreCatalogRepository {
    private wpdb $db;

    public function __construct( wpdb $db ) {
        $this->db = $db;
    }

    public function get_next_ids( string $post_type, string $post_status, int $after_id, int $limit ): array {
        $ids = $this->db->get_col(
            $this->db->prepare(
                'SELECT ID FROM %i WHERE post_type = %s AND post_status = %s AND ID > %d ORDER BY ID ASC LIMIT %d',
                $this->db->posts,
                $post_type,
                $post_status,
                $after_id,
                $limit
            )
        );

        return array_map( 'intval', $ids );
    }
}
