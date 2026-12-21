# hgabka/logger-bundle

Háromféle naplózás Symfony alkalmazásokhoz, adatbázisba (Doctrine) és/vagy fájlba:

1. **Kivétel-naplózás és email értesítés** – a nem kezelt kivételeket menti, és (opcionálisan) emailt küld róluk; az ismétlődő hibákat hash alapján összevonja és számolja.
2. **Akció-naplózás** – felhasználói műveletek (pl. „rendelés módosítva”) rögzítése a kontrollerekből.
3. **Oszlop-naplózás** – a `LoggableEntityInterface`-t megvalósító entitások mezőinek változása (régi/új érték) minden insert/update/delete esetén.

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
    column_logger:
        enabled: prod
        common_identifier: symfony
        translation_domain: logger
        log_request_data: true         # false: a POST és a request attribútumok nem kerülnek a sorokba (kisebb tábla)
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

A `$type` és a paraméterek a `logger` fordítási doménen keresztül kerülnek fordításra (`Resources/translations/logger.{hu,en}.yaml`). Ha a trait-et nem kontrollerben használod, a `EventDispatcherInterface`-t a `#[Required]` setter injektálja.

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

## Entitások

| Entitás | Tábla | Tartalom |
|---|---|---|
| `LogAction` | `hg_logger_log_action` | akció-napló |
| `LogColumn` | `hg_logger_log_column` | mezőváltozás-napló |
| `Notify` / `NotifyCall` | `hg_logger_notify` / `_call` | kivételek és előfordulásaik |

## Tesztek

A `require-dev` tartalmazza a szükséges csomagokat, a hgabka bundle-ök repóit a `composer.json` `repositories` szekciója adja, így a bundle önmagában is telepíthető és tesztelhető (a `git@github.com:...` url-ekhez SSH kulcs kell, kulcs nélkül cseréld őket `https://github.com/...`-ra):

```bash
composer install
vendor/bin/phpunit
```

## Licenc

MIT, lásd: [LICENSE](LICENSE).

## 8.2.0: `\DateTimeImmutable` (nem visszafelé kompatibilis)

A Doctrine DBAL 4.6 elavultnak jelölte a módosítható `datetime` típust, ezért a mezők `datetime_immutable` típusúak lettek (az SQL oszloptípus ugyanaz, migráció nem kell). A getter `\DateTimeImmutable`-t ad, a setter ilyet vár:

- `Entity\LogAction`: `getTime()`/`setTime()`, `getEndTime()`/`setEndTime()`, `getCreatedAt()`/`setCreatedAt()`, `getUpdatedAt()`/`setUpdatedAt()`;
- `Entity\LogColumn`, `Entity\Notify`, `Entity\NotifyCall`: `getCreatedAt()`/`setCreatedAt()`, `getUpdatedAt()`/`setUpdatedAt()`.

A `hgabka/utils-bundle` minimum verziója `^8.2`.

## 8.3.0: PHP 8.4 és típusos property-k

- Minimum PHP 8.4.
- Az osztályok property-i natív típust kaptak (ahol a kód ezt megengedi), a konstruktorban csak értékül adott paraméterek konstruktor-promóciót.
- BC: ha egy osztály felülír egy ilyen property-t, a felülíró deklarációnak ugyanazt a típust kell viselnie (a PHP property-típusok invariánsak).

## 8.4.0: natív típusok a visszatérési értékeken, paramétereken, property-ken

- Újabb natív visszatérési típusok (a kódból, PHPStan-nal levezetve), paramétertípusok (a nem felülírt metódusokon) és property-típusok.
- BC: ha egy osztály felülír egy ilyen metódust vagy property-t, a deklarációnak kompatibilisnek kell lennie (a property-típusok invariánsak).

## 8.5.0: típusos osztálykonstansok és további típusok

- Minden literális értékű osztálykonstans natív típust kapott (`public const string X = ...`, PHP 8.3+).
- További visszatérési, paraméter- és property-típusok (PHPStan-nal levezetve, a docblockokból és az alapértékekből).
- BC: ha egy osztály felülír egy típusos konstanst, a típusnak egyeznie vagy szűkebbnek kell lennie; a felülíró metódusok paramétere nem lehet szűkebb a szülőnél.

## 8.6.0: további típusok, hibajavítások

- A `LoggableTrait` a Monolog `Level` enumot használja (a deprecated `Logger::INFO`/`ERROR`/`getLevelName()` helyett); a `logFormErrors` a szintnevet menti (`ERROR`), nem az egész számot.
- BC: lásd a fentieket; a felülíró metódusok paramétere nem lehet szűkebb a szülőnél.

## 8.6.1

- Négy osztály `readonly class` lett.

## 8.9.4

- Típusos esemény- és logger-szignatúrák (a prioritás a Monolog szintneve), a Monolog `Level` az elavult `Logger` konstansok helyett az `ActionLogger`-ben.
- Javítások: `update()` a tömb extra paramétereket JSON-ként menti (eddig TypeError volt), a naplózott felhasználónak nem kell `getId()` metódus, `flush()` az eltávolított entitás argumentum nélkül, a `ColumnLogger` ciklusváltozója nem árnyékolja a forrását, az `ExceptionNotifier` ORM entity managert használ, az `ExceptionLogger` a Monolog loggert kapja.
- Minimum: `hgabka/utils-bundle` ^8.9.4.

## 8.10.0

- Kódkarbantartás: PHPStan 5-7. szint hibamentes, importok, `new` zárójelek nélkül.

## 8.11.0

- Új: `ExceptionNotifier::sendWarningMail()` negyedik paramétere, `$recipients`: a levelet a beállított címzettek helyett (egy üres tömb vagy `null` esetén azok mellett nem, azok helyett) a megadott címekre küldi. A `hgabka/cron-bundle` használja, hogy a feladatok hibáiról külön címzetteknek is szólhasson.
