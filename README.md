# TemplateHelper

[![Release](https://img.shields.io/github/v/release/franck-paul/TemplateHelper)](https://github.com/franck-paul/TemplateHelper/releases)
[![Date](https://img.shields.io/github/release-date/franck-paul/TemplateHelper)](https://github.com/franck-paul/TemplateHelper/releases)
[![Issues](https://img.shields.io/github/issues/franck-paul/TemplateHelper)](https://github.com/franck-paul/TemplateHelper/issues)
[![License](https://img.shields.io/github/license/franck-paul/TemplateHelper)](https://github.com/franck-paul/TemplateHelper/blob/main/LICENSE)

## Présentation

Regroupe des méthodes d’aide pour les thèmes et les fonctions de gabarit Dotclear.

## Fonction d’aide `compileTemplates()`

Pas encore implémenté :

Un outil asynchrone pour compiler les fichiers de template si nécessaire, sans attendre qu’une requête publique soit effectuée pour le blog courant.
À activer par un administrateur ou un superadministrateur.

## Fonction d’aide `getPHPCode()`

Cette méthode compile une valeur de template `{{tpl:WordCount …}}` :

```php
    /**
     * Compile template tag
     *
     * {{tpl:WordCount [attributes]}}
     * avec un ou plusieurs des attributs suivants :
     * - chars="0|1" affiche le nombre de caractères (0 = par défaut)
     * - words="0|1" affiche le nombre de mots (1 = par défaut)
     * - folios="0|1" affiche le nombre de feuillets (0 = par défaut)
     * - time="0|1" : affiche le temps de lecture estimé (0 = par défaut)
     * - wpm="nnn" : nombre de mots par minute (réglage du blog par défaut)
     * - list="0|1" : utilise le balisage ul/li (0 = aucun)
     *
     * Exemple :
     *
     * ```html
     * <p><strong>{{tpl:lang reading time:}}</strong> {{tpl:WordCount words="0" time="1"}}</p>
     * ```
     *
     * @param      array<string, mixed>|\ArrayObject<string, mixed>  $attr   Les attributs
     */
    public static function WordCount(array|ArrayObject $attr): string
    {
        // Vérifie les attributs
        $chars  = isset($attr['chars']) ? (int) $attr['chars'] : 0;
        $words  = isset($attr['words']) ? (int) $attr['words'] : 1;
        $folios = isset($attr['folios']) ? (int) $attr['folios'] : 0;
        $time   = isset($attr['time']) ? (int) $attr['time'] : 0;
        $wpm    = isset($attr['wpm']) ? (int) $attr['wpm'] : 0;
        $list   = isset($attr['list']) ? (int) $attr['list'] : 0;

        // Génère le code PHP
        return Dotclear\Plugin\TemplateHelper\Code::getPHPCode(
            // __METHOD__ . 'TemplateCode', // Méthode de ce fichier (même nom avec le suffixe 'TemplateCode')
            FrontendTemplateCode::WordCount(...),   // Méthode d’un autre fichier, sous forme de callable de première classe
            // [FrontendTemplateCode::class, 'WordCount'], // Méthode d’un autre fichier, sous forme de tableau de chaînes
            [
                My::id(),
                $wpm,
                (bool) $chars,
                (bool) $words,
                (bool) $folios,
                (bool) $time,
                (bool) $list,
                App::frontend()->template()->getFiltersParams($attr),
                App::frontend()->template()->getCurrentTag(),
            ],
        );

        // You may also use
        return Dotclear\Plugin\TemplateHelper\Code::getPHPTemplateValueCode(
            FrontendTemplateCode::WordCount(...),   // Méthode d’un autre fichier, sous forme de callable de première classe
            [
                My::id(),
                $wpm,
                (bool) $chars,
                (bool) $words,
                (bool) $folios,
                (bool) $time,
                (bool) $list,
            ],
            $attr,
        );
    }
```

Avec `$attr` égal à :

```php
[
    'list' => '1',
    'graceful_cut' => '230',
]
```

Et avec cette fonction `FrontendTemplaceCode::WordCount()` comme source pour le générateur de code des templates :

```php
class FrontendTemplateCode
{
    public static function WordCount(
        string $_id_,
        int $_wpm_,
        bool $_chars_,
        bool $_words_,
        bool $_folios_,
        bool $_time_,
        bool $_list_,
        array $_params_,
        string $_tag_
    ): void {
        $settings = App::blog()->settings()->get($_id_);
        $buffer   = \Dotclear\Plugin\wordCount\Helper::getCounters(
            App::frontend()->context()->posts->getExcerpt() . ' ' . App::frontend()->context()->posts->getContent(),
            $_wpm_ ?: $settings->wpm,
            true,
            $_chars_,
            $_words_,
            $_folios_,
            $_time_,
            $_list_
        );
        echo App::frontend()->context()::global_filters(
            $buffer,
            $_params_,
            $_tag_
        );
    }
}

```

Remarques :

- Utilisez des noms de classe **entièrement qualifiés** pour les méthodes externes.
- Les valeurs des variables doivent être fournies dans le **même ordre** que les arguments du code de template.
- Il est recommandé d’utiliser le motif `$_<name>_` pour les variables remplacées par les valeurs correspondantes, dans le même ordre que les paramètres de la méthode.
- Pour remplacer une variable **telle quelle** (utile pour du code HTML hors des balises PHP), donnez-lui un nom qui se termine par `_HTML` ou `_CODE`.
- Évitez les commentaires dans le code. Si nécessaire, placez-les dans la description de la fonction, avant sa déclaration.
- Pour exclure une ligne du résultat final, terminez-la par `// @phpcode-remove` ou `// @phpcode-ignore` (avec exactement une espace entre `//` et `@`).

Le générateur produira alors le code ci-dessous dans le template :

```php
<?php $settings = App::blog()->settings()->get('wordCount');
        $buffer   = \Dotclear\Plugin\wordCount\Helper::getCounters(
            App::frontend()->context()->posts->getExcerpt() . ' ' . App::frontend()->context()->posts->getContent(),
            0 ?: $settings->wpm,
            true,
            false,
            true,
            false,
            false,
            true
        );
        echo App::frontend()->context()::global_filters(
            $buffer,
            array (
  0 => NULL,
  'encode_xml' => 0,
  'encode_html' => 0,
  'cut_string' => 0,
  'lower_case' => 0,
  'upper_case' => 0,
  'encode_url' => 0,
  'remove_html' => 0,
  'capitalize' => 0,
  'strip_tags' => 0,
  'list' => '1',
  'graceful_cut' => '230',
),
            'WordCount'
        ); ?>
```

Autre exemple : cette méthode compile un bloc de template `<tpl:Series>` ... `</tpl:Series>` :

```php
/**
 * @param      array<string, mixed>|\ArrayObject<string, mixed>  $attr      The attribute
 * @param      string                                            $content   The content
 */
public static function Series(array|ArrayObject $attr, string $content): string
{
    $type  = isset($attr['type']) ? addslashes((string) $attr['type']) : 'serie';
    $limit = isset($attr['limit']) ? (int) $attr['limit'] : null;
    $combo = ['meta_id_lower', 'count', 'latest', 'oldest'];

    $sortby = 'meta_id_lower';
    if (isset($attr['sortby']) && in_array($attr['sortby'], $combo)) {
        $sortby = mb_strtolower((string) $attr['sortby']);
    }

    $order = 'asc';
    if (isset($attr['order']) && $attr['order'] == 'desc') {
        $order = 'desc';
    }

    return Code::getPHPTemplateBlockCode(
        FrontendTemplateCode::Series(...),
        [
            $type,
            $limit,
            $sortby,
            $order,
        ],
        $content,
    );
}
```

Avec `$attr` égal à `[]` et `$content` égal à :

```html
<li><a href="<?= App::frontend()->context()::global_filters(App::blog()->url() . App::url()->getURLFor('serie', rawurlencode(App::frontend()->context()->meta->meta_id)), [
    0             => null,
    'encode_xml'  => 0,
    'encode_html' => 0,
    'cut_string'  => 0,
    'lower_case'  => 0,
    'upper_case'  => 0,
    'encode_url'  => 0,
    'remove_html' => 0,
    'capitalize'  => 0,
    'strip_tags'  => 0,
], 'SerieURL') ?>" class="tag<?= App::frontend()->context()->meta->roundpercent ?>"><?= App::frontend()->context()::global_filters(App::frontend()->context()->meta->meta_id, [
    0             => null,
    'encode_xml'  => 0,
    'encode_html' => 0,
    'cut_string'  => 0,
    'lower_case'  => 0,
    'upper_case'  => 0,
    'encode_url'  => 0,
    'remove_html' => 0,
    'capitalize'  => 0,
    'strip_tags'  => 0,
], 'TagID') ?></a></li>
```

Pour le bloc `Series`, fournissez au générateur la fonction `FrontendTemplaceCode::Series()` :

```php
class FrontendTemplateCode
{
    public static function Series(
        string $_type_,
        mixed $_limit_,
        string $_sortby_,
        string $_order_,
        string $_content_HTML,  // Sera remplacé tel quel, sans traitement
    ): void {
        $series_options = [
            'meta_type' => $_type_,
            'limit'     => $_limit_,
        ];
        if ($_sortby_ !== 'meta_id_lower') {
            $series_options['order'] = $_sortby_ . ' ' . ($_order_ === 'asc' ? 'ASC' : 'DESC');
        }
        App::frontend()->context()->meta = App::meta()->computeMetaStats(App::meta()->getMetadata($series_options));
        if ($_sortby_ === 'meta_id_lower') {
            App::frontend()->context()->meta->lexicalSort($_sortby_, $_order_);
        } else {
            App::frontend()->context()->meta->sort($_sortby_, $_order_);
        }
        while (App::frontend()->context()->meta->fetch()) : ?>
            $_content_HTML
        <?php endwhile;
        App::frontend()->context()->meta = null;
        unset($series_options);
    }
}
```

Le bloc sera compilé en code PHP comme dans l’exemple suivant :

```php
<?php $series_options = [
            'meta_type' => 'serie',
            'limit'     => NULL,
        ];
        if ('meta_id_lower' !== 'meta_id_lower') {
            $series_options['order'] = 'meta_id_lower' . ' ' . ('asc' === 'asc' ? 'ASC' : 'DESC');
        }
        App::frontend()->context()->meta = App::meta()->computeMetaStats(App::meta()->getMetadata($series_options));
        if ('meta_id_lower' === 'meta_id_lower') {
            App::frontend()->context()->meta->lexicalSort('meta_id_lower', 'asc');
        } else {
            App::frontend()->context()->meta->sort('meta_id_lower', 'asc');
        }
        while (App::frontend()->context()->meta->fetch()) : ?>

    <li><a href="<?= Dotclear\Core\Frontend\Ctx::global_filters(App::blog()->url().App::url()->getURLFor("serie",rawurlencode(App::frontend()->context()->meta->meta_id)),array (
  0 => NULL,
  'encode_xml' => 0,
  'encode_html' => 0,
  'cut_string' => 0,
  'lower_case' => 0,
  'upper_case' => 0,
  'encode_url' => 0,
  'remove_html' => 0,
  'capitalize' => 0,
  'strip_tags' => 0,
),'SerieURL') ?>" class="tag<?= App::frontend()->context()->meta->roundpercent ?>"><?= Dotclear\Core\Frontend\Ctx::global_filters(App::frontend()->context()->meta->meta_id,array (
  0 => NULL,
  'encode_xml' => 0,
  'encode_html' => 0,
  'cut_string' => 0,
  'lower_case' => 0,
  'upper_case' => 0,
  'encode_url' => 0,
  'remove_html' => 0,
  'capitalize' => 0,
  'strip_tags' => 0,
),'TagID') ?></a></li>

        <?php endwhile;
        App::frontend()->context()->meta = null;
        unset($series_options); ?>
```
