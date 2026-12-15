<?php

class Faculty extends BaseModel
{
    protected static string $table = 'faculties';
    protected static array $columns = ['code', 'name'];
    protected static string $defaultSort = 'name ASC';
}
