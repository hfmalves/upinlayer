<?php

/** Run: php tests/integration/legal.php. Legal texts: drafts, publication and acceptance by the owner. */
require __DIR__ . '/_boot.php';

use App\Models\Legal\LegalAcceptancesModel;
use App\Services\Legal\LegalDocuments;

Config\Database::seeder()->call(App\Database\Seeds\MainSeeder::class);
$legal = new LegalDocuments();
foreach (LegalDocuments::TYPES as $type) {
    $draft = $legal->draft($type);
    check(count($draft) === 6 && $draft['pt']['body'] !== '' && $draft['en']['body'] !== '', "Draft missing: {$type}");
    check($legal->missing($type) !== [], 'A draft with open points could be published.');
    throws(InvalidArgumentException::class, static fn () => $legal->publish($type), 'An unfinished text was published.');
}
check(LegalDocuments::current() === [] && $legal->published('terms', 'pt') === null, 'A draft is public.');

$config = config(Config\Legal::class);
[$config->name, $config->taxNumber, $config->address, $config->email] = ['Teste, Lda.', '500000000', 'Rua 1', 'a@example.com'];
$legal->save('terms', ['pt' => ['title' => 'Termos', 'body' => "## Um\n- <b>dois</b>\n{{provider_name}}"], 'en' => ['title' => '', 'body' => '']]);
check($legal->missing('terms') === [], 'A finished text cannot be published.');
check($legal->publish('terms') === 1 && LegalDocuments::current() === ['terms' => 1], 'It was not published.');
$public = $legal->published('terms', 'fr');
check($public['locale'] === 'pt' && str_contains($public['body'], 'Teste, Lda.'), 'Wrong public text.');
check(LegalDocuments::html($public['body']) === '<h2 class="h5 mt-4">Um</h2><ul><li>&lt;b&gt;dois&lt;/b&gt;</li></ul><p>Teste, Lda.</p>', 'Wrong format.');

$user = $db->table('users')->where('client_id IS NOT NULL')->get()->getRowArray();
$user ??= ['id' => 1, 'name' => 'Ana'];
$client = (int) ($user['client_id'] ?? 1);
service('tenantContext')->run($client, static function () use ($legal, $user): void {
    check($legal->pending() === ['terms'], 'Nothing to accept.');
    check(!$legal->accept('terms', 9, $user, 'pt', '127.0.0.1'), 'Accepted a version that is not public.');
    check($legal->accept('terms', 1, $user, 'pt', '127.0.0.1') && $legal->accept('terms', 1, $user, 'pt', '127.0.0.1'), 'Not accepted.');
    check(count(model(LegalAcceptancesModel::class)->findAll()) === 1 && $legal->pending() === [], 'Wrong acceptance.');
});
// A new version has to be accepted again, and the old one stays.
check((int) $legal->draft('terms')['pt']['version'] === 2 && $legal->publish('terms') === 2, 'Wrong version.');
service('tenantContext')->run($client, static fn () => check($legal->pending() === ['terms'], 'The new version was not asked for.'));
check($legal->published('terms', 'pt', 1) !== null, 'The old version was lost.');
service('tenantContext')->run($client + 1, static fn () => check(model(LegalAcceptancesModel::class)->findAll() === [], 'Another company sees it.'));
echo "Legal: OK\n";
