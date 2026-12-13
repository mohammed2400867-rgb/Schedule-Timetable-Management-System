<?php

class Subject extends BaseModel
{
    protected static string $table = 'subjects';
    protected static array $columns = ['code', 'description'];
    protected static string $defaultSort = 'code ASC';
}
