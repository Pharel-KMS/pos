<?php
namespace SmartPOS\Core;

abstract class Controller
{
    protected Database $db;
    public function __construct() { $this->db = Database::instance(); }
    protected function requireLogin(): void { Auth::requireLogin(); }
    protected function requireRole(string ...$roles): void { Auth::requireRole(...$roles); }
    protected function csrf(): void { CSRF::check(); }
}
