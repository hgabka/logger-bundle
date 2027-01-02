# hgabka/logger-bundle

Négyféle naplózás Symfony alkalmazásokhoz, adatbázisba (Doctrine) és/vagy fájlba:

1. **Kivétel-naplózás és email értesítés** – a nem kezelt kivételeket menti, és (opcionálisan) emailt küld róluk; az ismétlődő hibákat hash alapján összevonja és számolja.
2. **Akció-naplózás** – felhasználói műveletek (pl. „rendelés módosítva”) rögzítése a kontrollerekből.
3. **Oszlop-naplózás** – a `LoggableEntityInterface`-t megvalósító entitások mezőinek változása (régi/új érték) minden insert/update/delete esetén.
4. **Belépés-naplózás** – a beállított tűzfalak belépései, sikertelen belépései, kilépései és megszemélyesítései, külön táblában és admin listában (`login_log`, alapból kikapcsolva; lásd [Belépések](#belépések)).

## Telepítés

```bash
composer require hgabka/logger-bundle
```

```php
// config/bundles.php
Hgabka\LoggerBundle\HgabkaLoggerBundle::class => ['all' => true],
```

A bundle a `hgabka/utils-bundle` `hgabka_utils.hgabka_utils` szolgáltatását, a Mailert és a Doctrine-t használja. A táblákat Doctrine migrációval kell létrehozni: `hg_logger_log_action`, `hg_logger_log_column`, `hg_logger_notify`, `hg_logger_notify_call`. Az entitások `hg_utils_longblob` típust használnak (a utils-bundle regisztrálja).

### Repók

A hgabka csomagok nem szerepelnek a Packagiten, ezért a projekt `composer.json`-jában fel kell venni a repóikat (a függőségek saját `repositories` mezőjét a Composer nem olvassa). A repók nyilvánosak, az `https` url-ekhez nem kell SSH kulcs. Aki GitHub SSH kulccsal dolgozik, használhatja a `git@github.com:hgabka/<név>.git` url-eket is. Kulcs nélkül az anonim GitHub API kérés-limit (60/óra) miatt a Composer előbb-utóbb tokent kérhet.

```json
"repositories": [
    {"type": "vcs", "url": "https://github.com/hgabka/logger-bundle.git"}
]
```

## Konfiguráció

```yaml
# config/packages/hgabka_logger.yaml
hgabka_logger:
    notifier:
        mails:
            enabled: prod              # always | prod | debug | never
            from_mail: info@hgabka.eu
            from_name: hgLoggerBundle
            return_path: ~             # a boríték-feladó (bounce cím); alapból a from_mail (SPF/DMARC illeszkedés miatt)
            subject: 'Exception a(z) [host] oldalon'
            recipients: [dev@example.com]
            send_only_if_new: false    # csak új (nem ismétlődő) hibáról küldjön levelet
            send_404: true
            dump_server: false         # a $_SERVER teljes tartalmát (titkokat is!) beleteszi a levélbe
        logging:
            enabled: prod              # always | prod | debug | never
            type:                      # hova naplózzon: file | database | both | none
                debug: none
                prod: both
            log_path: '%kernel.logs_dir%/exception'
            log_404: true
            dump_server: false         # a $_SERVER-t eltárolja a NotifyCall rekordban
    action_logger:
        enabled: prod
        common_identifier: symfony     # az `ident` mező értéke a rekordokban
        translation_domain: logger
        log_request_data: true         # false: a POST és a request attribútumok nem kerülnek a sorokba
    column_logger:
        enabled: prod
        common_identifier: symfony
        translation_domain: logger
        log_request_data: true         # false: a POST és a request attribútumok nem kerülnek a sorokba (kisebb tábla)
    login_log:
        enabled: false                 # belépések, sikertelen belépések, kilépések, megszemélyesítések külön naplóban
        firewalls: [admin]
    restricted_roles: [ROLE_SUPER_ADMIN]  # az ilyen szerepű felhasználók naplósorait csak az látja, akinek megvan a szerep
    retention:                         # megőrzés napokban a hgabka:logger:purge számára; ~ (alapérték): nincs törlés
        action: ~
        column: ~
        login: ~
        exception: ~
```

## Használat

### Kivételek

Nincs teendő: az `ExceptionListener` a `kernel.exception` eseményre feliratkozik, és az `ExceptionNotifier::trigger()` a beállítások szerint fájlba (`ExceptionLogger`, `ExceptionLogFormatter`) és/vagy adatbázisba (`Notify` + `NotifyCall` – egy hibához több előfordulás) menti, ill. emailt küld. Egyedi figyelmeztető levél: `ExceptionNotifier::sendWarningMail($message, $body, $subject = null, $recipients = null)` (a `$recipients` tömb a beállított címzettek helyett kapja a levelet; a küldés kapcsolóját, `mails.enabled`, ez nem nézi: azt a hívó ellenőrizze az `isMailSendingEnabled()`-del).

### Akciók

A `Traits\LoggableTrait` (vagy a kész `Controller\LoggableController` ős) védett metódusokat ad, amik `LogActionEvent`-eket dobnak; az `ActionLogSubscriber` ezekből ír `LogAction` rekordot (időpont, befejezés ideje, user, eredeti user impersonate esetén, IP, user agent, URL, POST, siker/hiba).

```php
class OrderController extends LoggableController
{
    public function save(Order $order, Request $request)
    {
        $this->logStart('order.save', ['%id%' => $order->getId()], $order);
        // ... munka ...
        $this->logUpdate(['%step%' => 'invoice']);
        $this->logDone();
    }
}
```

| Metódus | Hatás |
|---|---|
| `logStart($type, $params, $object, $priority, $extra)` | akció megnyitása (`hgabka_logger.log_start`) |
| `logUpdate($params, $object, $priority, $extra)` | megnyitott akció frissítése |
| `logDone()` | akció lezárása |
| `logError($object, $extra)` / `logFormErrors($type, $params, $form, $object)` | hiba / űrlaphibák rögzítése |
| `actionLog(...)` | egyszeri start+done |

Egy-egy eseménynél a `LogActionEvent::setLogRequestData(false)` a beállítástól függetlenül kihagyja a POST adatot és a request attribútumokat. Az egyszeri (`EVENT_LOG`) bejegyzés sikeresnek számít, kivéve az `ERROR` prioritásút.

A `$type` és a paraméterek a `logger` fordítási doménen keresztül kerülnek fordításra (`Resources/translations/logger.{hu,en}.yaml`). Ha a trait-et nem kontrollerben használod, a `EventDispatcherInterface`-t a `#[Required]` setter injektálja.

### Belépések

Alapból ki van kapcsolva: ilyenkor a belépésekről semmilyen napló nem készül. `login_log.enabled: true` esetén a `firewalls` alatt felsorolt tűzfalak belépései, sikertelen belépései, kilépései és megszemélyesítései naplózódnak, a saját táblájukba (`LogLogin`, `hg_logger_log_login`). A műveletnaplóba egyik esetben sem kerül belépés. `admin.enabled` mellett saját admin listája van (**Belépések**, `/admin/log/logins/list`), saját jogosultsággal (`hgabka_logger.admin.log_login`). Több figyelt tűzfalnál a listán tűzfal oszlop és szűrő is van. Bármilyen `UserInterface` user osztállyal működik; a `user_id` csak szám azonosítónál töltődik. A kérés adatai (jelszó) nem mentődnek. Sikertelen belépésnél a begépelt felhasználónév kerül a sorba (ha valaki oda a jelszavát írta, az is). A kapcsolója csak a `login_log.enabled`: minden környezetben ír. Megőrzés: `retention.login`.

### Korlátozott láthatóság

A `restricted_roles` egyik szerepével (örökölttel is) rendelkező felhasználó művelet-, mezőváltozás- és belépés-napló sorai a `restricted_role` oszlopban megkapják a szerepet, és az admin listákban, ill. az adatlapon csak az látja őket, akinek megvan. Ha több is illik, a listában előrébb álló számít, ezért a legerősebb legyen elöl. A jelölés íráskor történik, a régebbi sorok mindenkinek látszanak. A rekord előzményeiből a rejtett sorok hiányoznak. Üres lista: nincs jelölés.

### Mezőváltozások

```php
use Hgabka\LoggerBundle\Helper\LoggableEntityInterface;

class Product implements LoggableEntityInterface
{
    public function getLogFields(): ?array { return ['name', 'price']; }   // [] = minden mező, null = semmi
    public function getNotLogFields(): ?array { return ['internalNote']; }
}
```

A `ColumnLogListener` a Doctrine `onFlush` eseményén fut, és mezőnként egy `LogColumn` sort készít (tábla, osztály, `foreign_id`, régi/új érték, módosítás típusa, user, URL, controller, kliens adatok). Törléskor az entitás teljes adata JSON-ként a `data` mezőbe kerül; beszúrásnál csak az első sorba (nem mezőnként ismételve), módosításnál sehova (a változás az old/new értékben van). Ha `getLogFields()` üres tömb, minden mezőt naplóz, kivéve a `createdAt`/`updatedAt`-et.

A `getNotLogFields()` mezői sem a mezőnkénti sorokba, sem a `data` JSON-ba nem kerülnek be. Ha az entitás `PasswordAuthenticatedUserInterface`, az a mező is kimarad, amelynek az értéke a `getPassword()` eredménye (bármi is a neve). Más titkokat (tokenek, API kulcsok) a `getNotLogFields()`-ben kell felsorolni. A mentett request adatokban (POST, attribútumok, a kivételeknél GET is) a titokra utaló nevű mezők (`password`, `token`, `secret`, `api_key` stb.) értéke `***`. Ez név alapján működik: más nevű titkos mezőknél `log_request_data: false` javasolt. Az URL (query string) nincs szűrve.

## Régi sorok törlése

A naplótáblák korlátlanul nőnek, amíg a `hgabka_logger.retention` alatt nincs megadva, hány napig kell megőrizni a sorokat (naplónként külön):

```yaml
hgabka_logger:
    retention:
        action: 365
        column: 180
        login: 365
        exception: 90
```

```bash
bin/console hgabka:logger:purge --dry-run   # csak megszámolja, mit törölne
bin/console hgabka:logger:purge
```

- A törlés 1000 soros kötegekben történik, hogy egy nagy tábla se legyen sokáig lefoglalva.
- A kulcsok a naplókat jelölik: `action` a műveletek, `column` a mezőváltozások, `login` a belépések, `exception` a kivételek. A `login` a `login_log` kikapcsolása után is törli a korábban mentett belépéseket.
- `exception`: a régi előfordulások (`NotifyCall`) törlődnek, maga a hiba (`Notify`) csak akkor, ha egy előfordulása sem maradt. Ha később újra előjön, új hibának számít (levelet is küld).
- A fájlba írt naplókat nem érinti.
- A MySQL a törölt sorok helyét a táblán belül újrahasznosítja, a tábla fájlja magától nem lesz kisebb (ahhoz `OPTIMIZE TABLE` kell).

Ha a `hgabka/cron-bundle` telepítve van, a parancs naponta magától fut (`40 3 * * *`; retention nélkül nem töröl semmit). Cron-bundle nélkül a crontabba kell felvenni.

## Admin

A naplók Sonata listái (a kivételek kivételével csak olvashatók), alapból kikapcsolva:

```yaml
hgabka_logger:
    admin:
        enabled: true
```

- **Mezőváltozások** (`/admin/log/changes/list`) és **Műveletek** (`/admin/log/actions/list`); szűrés felhasználóra, időszakra, entitásra és azonosítóra. Az azonosítóra kattintva a rekord előzményei látszanak, a változás adatlapján az ugyanakkor mentett többi mező is.
- A POST adat és a request attribútumok nem jelennek meg. A `data` mező igen: a 8.12.0 előtt mentett sorokban jelszó hash is lehet.
- **Belépések** (`/admin/log/logins/list`, `hgabka_logger.admin.log_login`): csak `login_log.enabled` mellett; időpont, felhasználó, esemény, siker, IP (több figyelt tűzfalnál tűzfal is), ezekre szűréssel; az adatlapon a hiba oka és a böngésző is.
- **Kivételek** (`/admin/log/exceptions/list`, `hgabka_logger.admin.log_exception`): a `Notify` sorok stack trace-szel, a kérés adataival (a titkos mezők kitakarva) és az utolsó előfordulások idejével. A `NotifyCall` `server` adata nem jelenik meg. Itt törölni is lehet (egyenként és csoportosan): ha a hiba újra előjön, újnak számít, és e-mail is megy róla. A `restricted_roles` erre nem vonatkozik.
- A jogosultságot a Sonata security handlere adja (`hgabka_logger.admin.log_column`, `log_action`, `log_login`, `log_exception`): role handlerrel a super admin látja, más csak külön jogosultsággal.
- Nagy táblákhoz: a sorok `id` szerint rendezettek, a lapozó nem számolja meg őket (nincs összdarabszám; a kivételek listáján van).
- A 8.12.0 új indexeket hoz a `hg_logger_log_action` és `hg_logger_log_column` táblákra (`entity_class, foreign_id` és `created_at`): frissítés után migráció kell, nagy táblán ez eltarthat egy ideig.

## Entitások

| Entitás | Tábla | Tartalom |
|---|---|---|
| `LogAction` | `hg_logger_log_action` | akció-napló |
| `LogColumn` | `hg_logger_log_column` | mezőváltozás-napló |
| `LogLogin` | `hg_logger_log_login` | belépés-napló |
| `Notify` / `NotifyCall` | `hg_logger_notify` / `_call` | kivételek és előfordulásaik |

## Tesztek

A `require-dev` tartalmazza a szükséges csomagokat, a hgabka bundle-ök repóit a `composer.json` `repositories` szekciója adja, így a bundle önmagában is telepíthető és tesztelhető (a `git@github.com:...` url-ekhez SSH kulcs kell, kulcs nélkül cseréld őket `https://github.com/...`-ra):

```bash
composer install
vendor/bin/phpunit
```

## 8.16.0

- A mentett kivétel naplósorának azonosítója bekerül a kérés attribútumai közé (`ExceptionNotifier::LOG_ID_ATTRIBUTE`), így egy értesítés linkelhet rá (hgabka/notification-bundle 8.3-tól).

## 8.15.5

- Az időzített feladat rövid, fordítható címet kapott, ezt mutatja a `hgabka/cron-bundle` adminja a parancsnév helyett. A `hgabka/utils-bundle` 8.23 vagy újabb kell.

## 8.15.4

- Javítás: az akció- és oszlopnapló 500-as hibát adott, ha az útvonal controllerét tömbként (`[Osztály::class, 'metódus']`) adták meg.

## 8.15.0: kivétel-lista az adminban

- **Kivételek** lista (`admin.enabled`), törléssel; migráció nem kell.
- 8.15.1: a belépés- és a kivétel-lista breadcrumb fordításai; 8.15.2: a kivétel-lista pontos darabszámot ír; 8.15.3: tűzfal oszlop és szűrő a belépés-naplóban, ha több tűzfal van.

## 8.14.0: külön belépés-napló

A 8.13.0 a belépéseket még a műveletnaplóba írta; mostantól a `hg_logger_log_login` táblába kerülnek. Frissítés után migráció kell.

## 8.13.0: belépés-napló, korlátozott sorok

Új `restricted_role` oszlop a `hg_logger_log_action` és a `hg_logger_log_column` táblában: a frissítés után migráció kell.

## 8.12.0: napló admin, régi sorok törlése

- A naplók csak olvasható Sonata listái (`admin.enabled`), `retention` és `hgabka:logger:purge`; a jelszó hash kimarad a mezőváltozás-napló `data` mezőjéből.
- Új indexek a `hg_logger_log_action` és `hg_logger_log_column` táblákon: a frissítés után migráció kell.

## 8.11.0

- Új: `ExceptionNotifier::sendWarningMail()` negyedik paramétere, `$recipients`: a levelet a beállított címzettek helyett (egy üres tömb vagy `null` esetén azok mellett nem, azok helyett) a megadott címekre küldi. A `hgabka/cron-bundle` használja, hogy a feladatok hibáiról külön címzetteknek is szólhasson.

## 8.10.0

- Kódkarbantartás: PHPStan 5-7. szint hibamentes, importok, `new` zárójelek nélkül.

## 8.9.4

- Típusos esemény- és logger-szignatúrák (a prioritás a Monolog szintneve), a Monolog `Level` az elavult `Logger` konstansok helyett az `ActionLogger`-ben.
- Javítások: `update()` a tömb extra paramétereket JSON-ként menti (eddig TypeError volt), a naplózott felhasználónak nem kell `getId()` metódus, `flush()` az eltávolított entitás argumentum nélkül, a `ColumnLogger` ciklusváltozója nem árnyékolja a forrását, az `ExceptionNotifier` ORM entity managert használ, az `ExceptionLogger` a Monolog loggert kapja.
- Minimum: `hgabka/utils-bundle` ^8.9.4.

## 8.6.1

- Négy osztály `readonly class` lett.

## 8.6.0: további típusok, hibajavítások

- A `LoggableTrait` a Monolog `Level` enumot használja (a deprecated `Logger::INFO`/`ERROR`/`getLevelName()` helyett); a `logFormErrors` a szintnevet menti (`ERROR`), nem az egész számot.
- BC: lásd a fentieket; a felülíró metódusok paramétere nem lehet szűkebb a szülőnél.

## 8.5.0: típusos osztálykonstansok és további típusok

- Minden literális értékű osztálykonstans natív típust kapott (`public const string X = ...`, PHP 8.3+).
- További visszatérési, paraméter- és property-típusok (PHPStan-nal levezetve, a docblockokból és az alapértékekből).
- BC: ha egy osztály felülír egy típusos konstanst, a típusnak egyeznie vagy szűkebbnek kell lennie; a felülíró metódusok paramétere nem lehet szűkebb a szülőnél.

## 8.4.0: natív típusok a visszatérési értékeken, paramétereken, property-ken

- Újabb natív visszatérési típusok (a kódból, PHPStan-nal levezetve), paramétertípusok (a nem felülírt metódusokon) és property-típusok.
- BC: ha egy osztály felülír egy ilyen metódust vagy property-t, a deklarációnak kompatibilisnek kell lennie (a property-típusok invariánsak).

## 8.3.0: PHP 8.4 és típusos property-k

- Minimum PHP 8.4.
- Az osztályok property-i natív típust kaptak (ahol a kód ezt megengedi), a konstruktorban csak értékül adott paraméterek konstruktor-promóciót.
- BC: ha egy osztály felülír egy ilyen property-t, a felülíró deklarációnak ugyanazt a típust kell viselnie (a PHP property-típusok invariánsak).

## 8.2.0: `\DateTimeImmutable` (nem visszafelé kompatibilis)

A Doctrine DBAL 4.6 elavultnak jelölte a módosítható `datetime` típust, ezért a mezők `datetime_immutable` típusúak lettek (az SQL oszloptípus ugyanaz, migráció nem kell). A getter `\DateTimeImmutable`-t ad, a setter ilyet vár:

- `Entity\LogAction`: `getTime()`/`setTime()`, `getEndTime()`/`setEndTime()`, `getCreatedAt()`/`setCreatedAt()`, `getUpdatedAt()`/`setUpdatedAt()`;
- `Entity\LogColumn`, `Entity\Notify`, `Entity\NotifyCall`: `getCreatedAt()`/`setCreatedAt()`, `getUpdatedAt()`/`setUpdatedAt()`.

A `hgabka/utils-bundle` minimum verziója `^8.2`.

## Licenc

MIT, lásd: [LICENSE](LICENSE).
