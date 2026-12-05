
<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Dbcheck extends CI_Controller
{
    public function index()
    {
        $result = $this->db->query('SELECT 1 AS connected');

        if ($result) {
            echo "Database connected successfully!";
        } else {
            echo "Database connection failed!";
        }
    }
}
