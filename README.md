# FeatureFlagBundle

Feature flags pour Symfony (7.3+ / 8.x) : flags déclarés sous forme de **classes**, état stocké dans un **fichier JSON**, **scopes** (global, par utilisateur, par équipe…), **commandes console**, fonction **Twig** et attribut **`#[RequiresFeature]`**.

Aucune dépendance en dehors des composants Symfony.

---

## Installation

### 1. Depuis un dépôt Git privé (ou Packagist)

```bash
composer config repositories.feature-flag vcs https://github.com/votre-org/feature-flag-bundle
composer require ridersquare/feature-flag-bundle
```

### 2. En développement local (dossier voisin du projet)

```bash
composer config repositories.feature-flag path ../feature-flag-bundle
composer require ridersquare/feature-flag-bundle:@dev
```

### 3. Activer le bundle

Si Flex n'enregistre pas le bundle automatiquement :

```php
// config/bundles.php
return [
    // ...
    RiderSquare\FeatureFlagBundle\FeatureFlagBundle::class => ['all' => true],
];
```

## Configuration (facultative)

Toutes les valeurs ci-dessous sont les valeurs par défaut.

```yaml
# config/packages/feature_flag.yaml
feature_flag:
    storage_file: '%kernel.project_dir%/var/features.json'   # état des flags
    features_directory: '%kernel.project_dir%/src/Feature'   # où feature:create écrit les classes
    features_namespace: 'App\Feature'                        # namespace des classes générées
```

Ajoutez le fichier d'état à `.gitignore` :

```
/var/features.json
```

> Les classes de flags doivent se trouver dans un dossier **autoconfiguré** (c'est le cas de `src/` avec le `services.yaml` par défaut de Symfony, tant que `src/Feature` n'est pas dans les `exclude`).

---

## Utilisation

### Créer un flag

```bash
php bin/console feature:create fleet:charge-policy
```

Génère `src/Feature/FleetChargePolicyFeature.php` :

```php
namespace App\Feature;

use RiderSquare\FeatureFlagBundle\FeatureInterface;

final class FleetChargePolicyFeature implements FeatureInterface
{
    public function name(): string
    {
        return 'fleet:charge-policy';
    }

    public function default(): bool
    {
        return false;
    }
}
```

Vous pouvez aussi écrire la classe à la main : toute classe qui implémente `FeatureInterface` est détectée automatiquement.

### Commandes

| Commande | Rôle | Options |
|---|---|---|
| `feature:list [scope]` | Liste les flags et leur statut | choix de scope interactif |
| `feature:toggle <nom> <on\|off>` | Active ou désactive | `--scope=user:42` |
| `feature:create <nom>` | Génère la classe du flag | `--enabled` |
| `feature:delete <nom>` | Supprime la classe et l'état | `--force` / `-f` |
| `feature:prune` | Nettoie les entrées orphelines | `--dry-run`, `--force` |

```bash
php bin/console feature:toggle fleet:charge-policy on
php bin/console feature:toggle fleet:charge-policy off --scope=user:42
php bin/console feature:list
```

### Dans le code

```php
use RiderSquare\FeatureFlagBundle\FeatureManager;

public function __construct(private readonly FeatureManager $features) {}

$this->features->isEnabled('fleet:charge-policy');               // scope "all"
$this->features->isEnabled('fleet:charge-policy', 'user:'.$id);  // scope utilisateur
$this->features->set('fleet:charge-policy', true, 'team:7');     // écrire un état
```

### Dans Twig

Disponible si `symfony/twig-bundle` est installé :

```twig
{% if feature_enabled('fleet:charge-policy') %}...{% endif %}
{% if feature_enabled('fleet:charge-policy', 'user:' ~ app.user.id) %}...{% endif %}
```

### Sur une route

```php
use RiderSquare\FeatureFlagBundle\Attribute\RequiresFeature;

#[RequiresFeature('fleet:charge-policy')]   // toute la classe
class ChargePolicyController extends AbstractController
{
    #[Route('/charge-policy/export')]
    #[RequiresFeature('fleet:export')]      // en plus, sur cette action
    public function export(): Response { /* ... */ }
}
```

Flag désactivé : réponse **404**. Si plusieurs attributs sont présents, tous les flags doivent être actifs. Le scope de l'attribut est fixe (`all` par défaut) ; pour un scope dynamique, utilisez `isEnabled()`.

---

## Résolution d'un flag

Pour un scope donné, la valeur est cherchée dans cet ordre :

1. la valeur stockée pour ce scope ;
2. sinon la valeur stockée pour `all` ;
3. sinon `default()` de la classe du flag.

Un flag inconnu lève une `InvalidArgumentException`.

Format de `var/features.json` :

```json
{
    "all":     { "fleet:charge-policy": true },
    "user:42": { "fleet:charge-policy": false }
}
```

---

## Déploiement

```bash
php bin/console cache:clear
php bin/console feature:prune --force   # après cache:clear
```

- L'état est **local à chaque serveur**. Avec plusieurs serveurs ou conteneurs, chacun a sa copie : pour un état partagé, remplacez `load()` et `write()` de `FeatureManager` par un stockage Doctrine ou Redis.
- Créer ou supprimer une classe de flag nécessite un `cache:clear` en production.

---

## Tests du projet qui utilise le bundle

Utilisez un fichier d'état dédié à l'environnement `test`, pour ne pas écraser le vôtre :

```yaml
# config/packages/feature_flag.yaml
when@test:
    feature_flag:
        storage_file: '%kernel.project_dir%/var/features_test.json'
```

```php
static::getContainer()->get(FeatureManager::class)->set('fleet:charge-policy', true);
```

## Tests du bundle

```bash
composer install
composer test
```

---

## Migrer un projet qui contient déjà la version « maison »

1. Installer le bundle (section Installation).
2. Supprimer du projet : `FeatureInterface`, `FeatureManager`, l'attribut `RequiresFeature`, `RequiresFeatureListener`, `FeatureExtension` et les commandes `Feature*Command`.
3. Remplacer les imports dans vos classes de flags et vos services :

```bash
grep -rlE 'App\\Feature\\(FeatureInterface|FeatureManager|Attribute\\RequiresFeature)' src tests \
  | xargs sed -i -E \
      -e 's/App\\Feature\\FeatureInterface/RiderSquare\\FeatureFlagBundle\\FeatureInterface/g' \
      -e 's/App\\Feature\\FeatureManager/RiderSquare\\FeatureFlagBundle\\FeatureManager/g' \
      -e 's/App\\Feature\\Attribute\\RequiresFeature/RiderSquare\\FeatureFlagBundle\\Attribute\\RequiresFeature/g'
```

4. Les classes de flags qui sont dans le **même namespace** que l'ancienne interface (`App\Feature`) n'avaient pas de `use` : ajoutez `use RiderSquare\FeatureFlagBundle\FeatureInterface;` en tête de chaque fichier.
5. Retirer la section `when@test` du `FeatureManager` dans `services.yaml` et la remplacer par la config `feature_flag` ci-dessus.
6. `php bin/console cache:clear && php bin/console feature:list`.

Le format de `var/features.json` est inchangé : l'état existant est conservé.

---

## Renommer le vendor et le namespace

Le bundle est livré sous `ridersquare/feature-flag-bundle` et `RiderSquare\FeatureFlagBundle`. Pour utiliser votre propre nom :

```bash
grep -rlE 'RiderSquare|ridersquare' . --exclude-dir=vendor --exclude-dir=.git \
  | xargs sed -i -e 's/RiderSquare\\\\FeatureFlagBundle/MonOrg\\\\FeatureFlagBundle/g' \
                 -e 's/RiderSquare\\FeatureFlagBundle/MonOrg\\FeatureFlagBundle/g' \
                 -e 's#ridersquare/feature-flag-bundle#mon-org/feature-flag-bundle#g'
```

Vérifiez ensuite le résultat avec `git diff` et lancez `composer dump-autoload`.

## Licence

MIT
