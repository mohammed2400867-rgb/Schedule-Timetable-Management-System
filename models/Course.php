<?php

class Course extends BaseModel
{
    protected static string $table = 'courses';
    protected static array $columns = ['code', 'name'];
    protected static string $defaultSort = 'code ASC';
}
