import { execFileSync } from 'node:child_process';
import { readdirSync, statSync } from 'node:fs';
import { join, relative } from 'node:path';

const root = process.cwd();
const ignorar = new Set(['node_modules', 'vendor', '.git', '.tmp', '.cache', '.dsh', 'storage', 'public/uploads', 'dist']);

function recorrer(dir, salida = []) {
    for (const entrada of readdirSync(dir)) {
        if (ignorar.has(entrada)) {
            continue;
        }
        const ruta = join(dir, entrada);
        const info = statSync(ruta);
        if (info.isDirectory()) {
            recorrer(ruta, salida);
        } else {
            salida.push(ruta);
        }
    }
    return salida;
}

const archivos = recorrer(root);
const php = archivos.filter((f) => f.endsWith('.php'));
const js = archivos.filter((f) => f.endsWith('.js') && !f.includes('/public/assets/vendor/'));

for (const archivo of php) {
    execFileSync('php', ['-l', archivo], { stdio: 'pipe' });
}
for (const archivo of js) {
    execFileSync('node', ['--check', archivo], { stdio: 'pipe' });
}

execFileSync('php', ['tests/run.php'], { stdio: 'inherit' });

console.log(`Build OK: ${php.length} archivos PHP, ${js.length} archivos JS y pruebas del motor.`);
console.log(`Raíz: ${relative(process.cwd(), root) || '.'}`);
