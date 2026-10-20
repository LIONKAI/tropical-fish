<?php

/**
 * Model — Modelo base con acceso PDO compartido.
 */
abstract class Model
{
    protected PDO $db;

    public function __construct()
    {
        $this->db = Conexion::get();
    }
}
