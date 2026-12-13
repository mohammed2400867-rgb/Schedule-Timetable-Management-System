<?php

class Faculty extends BaseModel
{
    protected static string $table = 'faculty';
    protected static array $columns = ['name', 'designation', 'department', 'email', 'icon'];
    protected static string $defaultSort = 'name ASC';
}
