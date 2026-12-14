<?php

namespace FreePBX\modules;

require_once __DIR__ . '/autoload.php';

use BMO;
use FreePBX_Helpers;
use FreePBX\modules\Xmlphonebook\Access\AccessPolicy;
use FreePBX\modules\Xmlphonebook\Access\AccessRule;
use FreePBX\modules\Xmlphonebook\Access\PdoRuleRepository;
use FreePBX\modules\Xmlphonebook\Access\RuleRepository;
use FreePBX\modules\Xmlphonebook\Client\ClientLog;
use FreePBX\modules\Xmlphonebook\Contact\ContactManagerSource;
use FreePBX\modules\Xmlphonebook\Contact\ContactOrder;
use FreePBX\modules\Xmlphonebook\Contact\ContactSource;
use FreePBX\modules\Xmlphonebook\Contact\SortedContactSource;
use FreePBX\modules\Xmlphonebook\Feed\CachedPhonebookBuilder;
use FreePBX\modules\Xmlphonebook\Feed\FeedController;
use FreePBX\modules\Xmlphonebook\Feed\FeedRequest;
use FreePBX\modules\Xmlphonebook\Feed\LivePhonebookBuilder;
use FreePBX\modules\Xmlphonebook\Feed\PhonebookBuilder;
use FreePBX\modules\Xmlphonebook\Feed\PhotoController;
use FreePBX\modules\Xmlphonebook\PublicLink;
use FreePBX\modules\Xmlphonebook\Settings;
use FreePBX\modules\Xmlphonebook\Storage\ModuleConfigStore;
use InvalidArgumentException;

class Xmlphonebook extends FreePBX_Helpers implements BMO
{
    private ?string $error = null;

    public function install()
    {
        $this->publicLink()->create();
    }

    public function uninstall()
    {
        $this->publicLink()->remove();
    }

    public function backup()
    {
    }

    public function restore($backup)
    {
    }

    public function rules(): RuleRepository
    {
        return new PdoRuleRepository($this->FreePBX->Database);
    }

    public function feed(): FeedController
    {
        return new FeedController(
            new AccessPolicy($this->rules()),
            $this->phonebooks(...),
            $this->clients(),
            error_log(...),
        );
    }

    public function photos(): PhotoController
    {
        return new PhotoController(new AccessPolicy($this->rules()), $this->contacts(), error_log(...));
    }

    public function settings(): Settings
    {
        return new Settings($this->store());
    }

    public function doConfigPageInit($page)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }
        $action = $_POST['action'] ?? '';
        if ($action === 'delete') {
            $this->rules()->delete((int) $_POST['id']);
            return;
        }
        try {
            if ($action === 'save') {
                $this->rules()->save($this->ruleFromRequest($_POST));
            } elseif ($action === 'settings') {
                $this->settings()->setContactOrder((string) ($_POST['contactOrder'] ?? ''));
                $this->settings()->setCacheMinutes((string) ($_POST['cacheMinutes'] ?? ''));
                $this->store()->clear(CachedPhonebookBuilder::BUCKET);
            }
        } catch (InvalidArgumentException $error) {
            $this->error = $error->getMessage();
        }
    }

    public function showPage(array $request): string
    {
        $groups = $this->contacts()->availableGroups();
        $savingRule = ($request['action'] ?? '') === 'save' && $this->error !== null;
        if (($request['view'] ?? '') !== 'form' && !$savingRule) {
            return load_view(__DIR__ . '/views/grid.php', [
                'rules' => $this->rules()->all(),
                'groups' => $groups,
                'cacheMinutes' => $this->settings()->cacheMinutes(),
                'contactOrder' => $this->settings()->contactOrder(),
                'clients' => $this->clients()->recent(),
                'error' => $this->error,
            ]);
        }

        $id = (int) ($request['id'] ?? 0);
        $rule = $id > 0 ? $this->rules()->find($id) : null;
        $values = $savingRule ? $request : [
            'network' => (string) $rule?->network,
            'description' => $rule?->description,
            'groups' => $rule?->groupIds,
        ];

        return load_view(__DIR__ . '/views/form.php', [
            'id' => $id,
            'values' => $values,
            'groups' => $groups,
            'error' => $this->error,
        ]);
    }

    private function ruleFromRequest(array $request): AccessRule
    {
        $available = array_keys($this->contacts()->availableGroups());
        $id = (int) ($request['id'] ?? 0);

        return AccessRule::create(
            $id > 0 ? $id : null,
            (string) ($request['network'] ?? ''),
            (string) ($request['description'] ?? ''),
            array_intersect(array_map('intval', (array) ($request['groups'] ?? [])), $available),
        );
    }

    private function phonebooks(FeedRequest $request): PhonebookBuilder
    {
        $live = new LivePhonebookBuilder($this->contacts(), $request->formatter());
        $minutes = $this->settings()->cacheMinutes();

        return $minutes === 0
            ? $live
            : new CachedPhonebookBuilder(
                $live,
                $this->contacts(),
                $this->store(),
                $minutes,
                $request->variant(),
                time(...),
            );
    }

    private function clients(): ClientLog
    {
        return new ClientLog($this->store(), time(...));
    }

    private function store(): ModuleConfigStore
    {
        return new ModuleConfigStore($this);
    }

    private function contacts(): ContactSource
    {
        $source = new ContactManagerSource($this->FreePBX->Contactmanager);

        return $this->settings()->contactOrder() === ContactOrder::Original ? $source : new SortedContactSource($source);
    }

    private function publicLink(): PublicLink
    {
        return new PublicLink(__DIR__ . '/public', $this->FreePBX->Config->get('AMPWEBROOT') . '/xmlphonebook');
    }
}
