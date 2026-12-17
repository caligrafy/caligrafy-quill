<?php
use Caligrafy\Model;
class Loan extends Model { public $id; public $book_id; public $user_id; public $borrowed_at; public $due_at; public $returned_at; }
