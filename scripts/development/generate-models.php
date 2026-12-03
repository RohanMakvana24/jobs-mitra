<?php
// Maintenance helper: generates minimal Eloquent shells for migration tables that lack a model.
require __DIR__.'/../../backend/vendor/autoload.php';
use Illuminate\Support\Str;

$migrations = glob(__DIR__.'/../../backend/database/migrations/2026_*.php');
$tables = [];
foreach ($migrations as $path) {
    preg_match_all("/Schema::create\('([^']+)'/", file_get_contents($path), $matches);
    $tables = array_merge($tables, $matches[1]);
}
$tables = array_merge($tables, ['reservation_categories', 'employment_types', 'examination_types', 'student_preferred_departments', 'student_preferred_categories', 'student_preferred_districts']);
$exclude = ['role_user', 'permission_role', 'saved_recruitments', 'blog_tag_relations', 'blog_related_recruitments', 'recruitment_documents', 'student_preferred_departments', 'student_preferred_categories', 'student_preferred_districts'];
foreach (array_unique($tables) as $table) {
    if (in_array($table, $exclude, true)) continue;
    $class = Str::studly(Str::singular($table));
    $path = __DIR__.'/../../backend/app/Models/'.$class.'.php';
    if (file_exists($path)) continue;
    $body = "<?php\nnamespace App\\Models;\nuse Illuminate\\Database\\Eloquent\\Model;\nuse Illuminate\\Database\\Eloquent\\Factories\\HasFactory;\nclass {$class} extends Model\n{\n    use HasFactory;\n    protected \$table = '{$table}';\n    protected \$guarded = ['id'];\n}\n";
    file_put_contents($path, $body);
}
