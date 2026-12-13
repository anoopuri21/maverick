const assert = require('node:assert/strict');
const fs = require('node:fs');

for (const path of ['deploy.sh', 'scripts/shared-hosting-optimize.sh']) {
  const script = fs.readFileSync(path, 'utf8');
  assert.match(
    script,
    /if \[\[ "\$\{RUN_MIGRATIONS:-0\}" == "1" \]\]; then[\s\S]*?php artisan migrate --force[\s\S]*?else[\s\S]*?Skipping migrations\./,
    `${path} must only migrate when RUN_MIGRATIONS=1`,
  );
}

const runbook = fs.readFileSync('docs/SHARED_HOSTING.md', 'utf8');
assert.match(runbook, /RUN_MIGRATIONS=1 bash scripts\/shared-hosting-optimize\.sh/);
assert.match(runbook, /Routine deploys skip migrations/);

console.log('Deployment scripts require explicit opt-in before running migrations');
