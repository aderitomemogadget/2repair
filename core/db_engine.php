<?php
if (isset($_SERVER['SCRIPT_FILENAME']) && $_SERVER['SCRIPT_FILENAME'] == __FILE__) {
    exit();
}

// The legacy callers handle false return values from failed queries.
mysqli_report(MYSQLI_REPORT_OFF);

class DataObj
{
    public $db_link;
    public $db_res = 0;
    public $db_name = '';
    public $db_data = false;
    public $query;
    public $sSQLquery = '';
    public $db_pos = 0;
    public $db_rows = 0;

    public function getrows()
    {
        return $this->db_rows;
    }

    public function db_open($db_link = 0, $db_name = '', $query = '')
    {
        $this->db_close();
        if ($db_link instanceof mysqli || !$this->db_link) {
            $this->db_link = db_engine_link($db_link);
        }
        if ($db_name !== '') {
            $this->db_name = $db_name;
        }
        if ($query !== '') {
            $this->sSQLquery = unti_sql_injection($query);
        }

        $this->db_data = false;
        $this->db_pos = 0;
        $this->db_rows = 0;
        if ($this->sSQLquery === '' || !db_engine_select($this->db_link, $this->db_name)) {
            return false;
        }

        $this->db_res = mysqli_query($this->db_link, $this->sSQLquery);
        if ($this->db_res instanceof mysqli_result) {
            $this->db_rows = mysqli_num_rows($this->db_res);
            $this->db_data = mysqli_fetch_assoc($this->db_res) ?? false;
        }

        return $this->db_res;
    }

    public function db_close($c = 0)
    {
        if ($this->db_res instanceof mysqli_result) {
            mysqli_free_result($this->db_res);
        }
        $this->db_res = 0;
        if ($c && $this->db_link instanceof mysqli) {
            db_closedb_conection($this->db_link);
            $this->db_link = null;
        }
    }

    public function db_next()
    {
        if (!($this->db_res instanceof mysqli_result) || $this->EOF()) {
            return;
        }
        if ($this->BOF()) {
            $this->first();
            return;
        }

        $this->db_data = mysqli_fetch_assoc($this->db_res) ?? false;
        $this->db_pos++;
    }

    public function db_prev()
    {
        if (!($this->db_res instanceof mysqli_result)) {
            return;
        }
        if ($this->db_pos <= 0) {
            $this->db_pos = -1;
            return;
        }

        $this->fetch_at($this->db_pos - 1);
    }

    public function EOF()
    {
        return (int) ($this->db_pos >= $this->db_rows);
    }

    public function BOF()
    {
        return (int) ($this->db_pos < 0);
    }

    public function first()
    {
        $this->fetch_at(0);
    }

    public function last()
    {
        $this->fetch_at($this->db_rows - 1);
    }

    private function fetch_at($position)
    {
        if (!($this->db_res instanceof mysqli_result) || $position < 0 || $position >= $this->db_rows) {
            return;
        }
        if (mysqli_data_seek($this->db_res, $position)) {
            $this->db_data = mysqli_fetch_assoc($this->db_res) ?? false;
            $this->db_pos = $position;
        }
    }

    public function clear()
    {
        $this->db_data = [];
        $this->sSQLquery = '';
        $this->db_rows = 0;
        $this->db_pos = 0;
    }
}

function unti_sql_injection($sql)
{
	$sql=str_replace('concat(','',$sql);
	$sql=str_replace('sleep(','',$sql);
	$sql=str_replace('SLEEP(','',$sql);
	$sql=str_replace('1=1--','',$sql);
	$sql=str_replace("'a'='a",'',$sql);
	$sql=str_replace('"a"="a','',$sql);
	return $sql;
}

function db_engine_link($link = 0)
{
    if ($link instanceof mysqli) {
        return $link;
    }

    return $GLOBALS['db_engine_active_link'] ?? null;
}

function db_engine_select($link, $database)
{
    if (!($link instanceof mysqli)) {
        return false;
    }

    static $initialized = null;
    $managed = is_string($database) && in_array($link, $GLOBALS['db_engine_links'] ?? [], true);
    if (!mysqli_select_db($link, $database)) {
        if ($managed && $initialized !== null) {
            unset($initialized[$link]);
        }
        return false;
    }

    if ($managed) {
        $initialized ??= new WeakMap();
        if (isset($initialized[$link]) && $initialized[$link] === $database) {
            return true;
        }
        unset($initialized[$link]);
    }

    $charsetSet = mysqli_set_charset($link, 'utf8');
    $modeSet = mysqli_query($link, "SET SESSION sql_mode=''");
    if ($managed && $charsetSet && $modeSet === true) {
        $initialized[$link] = $database;
    }
    return true;
}

function Runquery($db_link, $db_name, $sql)
{
    global $db_last_insert_id, $db_affected_rows;
    $db_last_insert_id = 0;
    $db_affected_rows = 0;
    $db_link = db_engine_link($db_link);
    if (!db_engine_select($db_link, $db_name)) {
        return false;
    }

    $result = mysqli_query($db_link, unti_sql_injection($sql));
    if ($result !== false) {
        $db_last_insert_id = mysqli_insert_id($db_link);
        $db_affected_rows = mysqli_affected_rows($db_link);
    }

    return $result;
}

function db_opendb_conection($sServer, $sDB_user, $sPassword, $required = true)
{
    if (!$required) {
        // Test an optional override without replacing the active connection.
        try {
            return @mysqli_connect($sServer, $sDB_user, $sPassword);
        } catch (mysqli_sql_exception $error) {
            return false;
        }
    }

    global $last_conection;
    if ($last_conection instanceof mysqli) {
        $GLOBALS['db_engine_active_link'] = $last_conection;
        return $last_conection;
    }

    // mysql_connect reused an open connection with the same parameters.
    $key = hash('sha256', serialize([$sServer, $sDB_user, $sPassword]));
    $link = $GLOBALS['db_engine_links'][$key] ?? null;
    if (!$link) {
        $link = mysqli_connect($sServer, $sDB_user, $sPassword);
        if (!$link) {
            error_log('2repair database connection failed (MySQL ' . mysqli_connect_errno() . ')');
            exit('Could not connect to the database.');
        }

        $GLOBALS['db_engine_links'][$key] = $link;
    }

    $GLOBALS['db_engine_active_link'] = $link;
    return $link;
}

function db_closedb_conection($link)
{
    $link = db_engine_link($link);
    if (!$link) {
        return false;
    }

    foreach ($GLOBALS['db_engine_links'] ?? [] as $key => $cachedLink) {
        if ($cachedLink === $link) {
            unset($GLOBALS['db_engine_links'][$key]);
        }
    }
    if (($GLOBALS['db_engine_active_link'] ?? null) === $link) {
        $links = $GLOBALS['db_engine_links'] ?? [];
        $GLOBALS['db_engine_active_link'] = end($links) ?: null;
    }

    return mysqli_close($link);
}

function db_error($link = 0)
{
    $link = db_engine_link($link);
    return $link ? mysqli_errno($link) . ': ' . mysqli_error($link) : mysqli_connect_errno() . ': ' . mysqli_connect_error();
}

function db_list_fields($database, $table, $link = 0)
{
    $link = db_engine_link($link);
    if (!$link || $database === '' || $table === '') {
        return false;
    }

    $quote = chr(96);
    $database = $quote . str_replace($quote, $quote . $quote, $database) . $quote;
    $table = $quote . str_replace($quote, $quote . $quote, $table) . $quote;
    return mysqli_query($link, "SELECT * FROM $database.$table LIMIT 0");
}

function db_engine_field($result, $index)
{
    if (!($result instanceof mysqli_result) || $index < 0 || $index >= mysqli_num_fields($result)) {
        return false;
    }

    return mysqli_fetch_field_direct($result, $index);
}

function db_field_name($result, $index)
{
    $field = db_engine_field($result, $index);
    return $field ? $field->name : false;
}

function Field_len($result, $index)
{
    $field = db_engine_field($result, $index);
    return $field ? $field->length : false;
}

function Field_type($result, $index)
{
    $field = db_engine_field($result, $index);
    if (!$field) {
        return false;
    }

    return match ($field->type) {
        MYSQLI_TYPE_STRING, MYSQLI_TYPE_VAR_STRING => 'string',
        MYSQLI_TYPE_BIT, MYSQLI_TYPE_TINY, MYSQLI_TYPE_SHORT, MYSQLI_TYPE_LONG,
        MYSQLI_TYPE_LONGLONG, MYSQLI_TYPE_INT24 => 'int',
        MYSQLI_TYPE_FLOAT, MYSQLI_TYPE_DOUBLE, MYSQLI_TYPE_DECIMAL, MYSQLI_TYPE_NEWDECIMAL => 'real',
        MYSQLI_TYPE_TIMESTAMP => 'timestamp',
        MYSQLI_TYPE_YEAR => 'year',
        MYSQLI_TYPE_DATE, MYSQLI_TYPE_NEWDATE => 'date',
        MYSQLI_TYPE_TIME => 'time',
        MYSQLI_TYPE_SET => 'set',
        MYSQLI_TYPE_ENUM => 'enum',
        MYSQLI_TYPE_GEOMETRY => 'geometry',
        MYSQLI_TYPE_DATETIME => 'datetime',
        MYSQLI_TYPE_TINY_BLOB, MYSQLI_TYPE_MEDIUM_BLOB, MYSQLI_TYPE_LONG_BLOB, MYSQLI_TYPE_BLOB => 'blob',
        MYSQLI_TYPE_NULL => 'null',
        default => 'unknown',
    };
}

function db_num_fields($result)
{
    return $result instanceof mysqli_result ? mysqli_num_fields($result) : false;
}

function db_get_last_insert_id($link = 0)
{
    $link = db_engine_link($link);
    return $link ? mysqli_insert_id($link) : false;
}

function db_real_escape_string($value)
{
    $link = db_engine_link();
    return $link ? mysqli_real_escape_string($link, $value) : false;
}

function save_log($sql,$user)
{
	global $site_shell_url;
	file_put_contents($site_shell_url.'files/bk/log'.date("Ymd"), $user.";".$sql."\n\n", FILE_APPEND);
}

