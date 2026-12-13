<?php

class Room extends BaseModel
{
    protected static string $table = 'rooms';
    protected static array $columns = ['number'];
    protected static string $defaultSort = 'number ASC';
}
