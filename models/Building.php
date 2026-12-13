<?php

class Building extends BaseModel
{
    protected static string $table = 'buildings';
    protected static array $columns = ['name'];
    protected static string $defaultSort = 'name ASC';
}
