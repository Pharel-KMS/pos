<?php
/**
 * Smart POS bilingual runtime.
 *
 * The application historically mixed t('key') calls with hard-coded English UI.
 * This runtime supplies one translation memory for both styles so French is
 * complete without changing database values, product names, customer names,
 * reference numbers, routes or other business data.
 */

function smartpos_translation_memory(): array
{
    static $map = null;
    if ($map === null) {
        $file = BASE_PATH . '/app/Helpers/translations_full.php';
        $map = is_file($file) ? (require $file) : [];
    }
    return $map;
}

function smartpos_translation_memory_lower(): array
{
    static $map = null;
    if ($map === null) {
        $map = [];
        foreach (smartpos_translation_memory() as $en => $fr) {
            $key=trim((string)$en); $map[function_exists('mb_strtolower')?mb_strtolower($key,'UTF-8'):strtolower($key)] = (string)$fr;
        }
    }
    return $map;
}

function smartpos_current_language(?string $lang = null): string
{
    if ($lang !== null) return in_array($lang, ['en','fr'], true) ? $lang : 'en';
    try {
        if (function_exists('language')) return language();
    } catch (Throwable) {}
    return 'en';
}

function smartpos_translate_dynamic(string $text, string $lang): ?string
{
    if ($lang !== 'fr') return $text;
    $trim = trim($text);
    if ($trim === '') return $text;

    $rules = [
        '/^(\d+) customer birthday reminder(s?)\.$/i' => fn($m) => $m[1] . ' rappel' . ((int)$m[1] === 1 ? '' : 's') . ' d’anniversaire client.',
        '/^(\d+) customer birthday(s?) coming up\.?$/i' => fn($m) => $m[1] . ' anniversaire' . ((int)$m[1] === 1 ? '' : 's') . ' client à venir.',
        '/^In (\d+) day(s?)$/i' => fn($m) => 'Dans ' . $m[1] . ' jour' . ((int)$m[1] === 1 ? '' : 's'),
        '/^Birthday in (\d+) day(s?)$/i' => fn($m) => 'Anniversaire dans ' . $m[1] . ' jour' . ((int)$m[1] === 1 ? '' : 's'),
        '/^Only ([\d., ]+) (.+) available\.?$/i' => fn($m) => 'Seulement ' . $m[1] . ' ' . $m[2] . ' disponible(s).',
        '/^Low stock\. Only ([\d., ]+) (.+) available\.?$/i' => fn($m) => 'Stock faible. Seulement ' . $m[1] . ' ' . $m[2] . ' disponible(s).',
        '/^OUT OF STOCK\. (.+) cannot be sold until stock is received\.$/i' => fn($m) => 'RUPTURE DE STOCK. ' . $m[1] . ' ne peut pas être vendu avant réception de nouveau stock.',
        '/^Customer selected:\s*(.+)$/i' => fn($m) => 'Client sélectionné : ' . $m[1],
        '/^(.+) selected\.$/i' => fn($m) => $m[1] . ' sélectionné.',
        '/^(.+) found\.$/i' => fn($m) => $m[1] . ' trouvé.',
        '/^Stock shift opened for\s+(.+)\.?$/i' => fn($m) => 'Service stock ouvert pour ' . $m[1] . '.',
        '/^Shift reconciliation completed as\s+(.+)\.$/i' => fn($m) => 'Rapprochement du service terminé avec le résultat : ' . smartpos_translate_phrase($m[1], 'fr') . '.',
        '/^Storekeeper reconciliation completed as\s+(.+)\.$/i' => fn($m) => 'Rapprochement du magasinier terminé avec le résultat : ' . smartpos_translate_phrase($m[1], 'fr') . '.',
        '/^Approved refund completed:\s*(.+)\. It will be deducted from the selected payment method\(s\) during shift reconciliation\.$/i' => fn($m) => 'Remboursement approuvé terminé : ' . $m[1] . '. Il sera déduit du ou des modes de paiement sélectionnés lors du rapprochement du service.',
        '/^Refund methods must add up exactly to\s*(.+)\.$/i' => fn($m) => 'Les modes de remboursement doivent totaliser exactement ' . $m[1] . '.',
        '/^(\d+) products? imported\.$/i' => fn($m) => $m[1] . ' produit(s) importé(s).',
        '/^(\d+) purchase line\(s\) imported\.$/i' => fn($m) => $m[1] . ' ligne(s) d’achat importée(s).',
        '/^Campaign created (\d+) customer-care action\(s\)\.$/i' => fn($m) => 'Campagne créée avec ' . $m[1] . ' action(s) de suivi client.',
        '/^Current total:\s*(.+)$/i' => fn($m) => 'Total actuel : ' . $m[1],
        '/^(.+) remains\.$/i' => fn($m) => 'Il reste ' . $m[1] . '.',
        '/^(.+) received\.$/i' => fn($m) => $m[1] . ' reçu.',
        '/^(.+) recorded\.$/i' => fn($m) => $m[1] . ' enregistré.',
        '/^Birthday today$/i' => fn($m) => 'Anniversaire aujourd’hui',
        '/^Installment received\. Remaining balance: (.+)\.$/i' => fn($m) => 'Versement reçu. Solde restant : ' . $m[1] . '.',
        '/^([\d.,]+)% paid$/i' => fn($m) => $m[1] . '% payé',
        '/^(.+) cannot be placed on layaway\. Layaway is for physical retail stock that can be reserved for collection\.$/i' => fn($m) => $m[1] . ' ne peut pas être mis en paiement échelonné. Le paiement échelonné est réservé aux produits physiques de vente au détail suivis en stock et pouvant être réservés pour retrait.',
        '/^(.+) is a combo product\. Layaway currently requires a normal physical stock item\.$/i' => fn($m) => $m[1] . ' est un produit composé. Le paiement échelonné exige actuellement un article physique normal suivi en stock.',
        '/^(.+) is recipe-controlled and cannot be reserved as a layaway item\.$/i' => fn($m) => $m[1] . ' est géré par une recette et ne peut pas être réservé en paiement échelonné.',
        '/^There is not enough available stock in the source place\. Some stock may be reserved for Layaway Payment\.$/i' => fn($m) => 'Le stock disponible dans le lieu source est insuffisant. Une partie du stock peut être réservée pour un paiement échelonné.',
        '/^There is not enough available stock in the source place\. Some stock may be reserved for Layaway Payment or a website order\.$/i' => fn($m) => 'Le stock disponible dans le lieu source est insuffisant. Une partie du stock peut être réservée pour un paiement échelonné ou une commande du site.',
        '/^(.+) cannot be placed on layaway because it is not a physical tracked-stock retail product\.$/i' => fn($m) => $m[1] . ' ne peut pas être mis en paiement échelonné car ce n’est pas un produit physique de vente au détail suivi en stock.',
        '/^(.+) cannot be placed on layaway because it is a combo product\.$/i' => fn($m) => $m[1] . ' ne peut pas être mis en paiement échelonné car il s’agit d’un produit composé.',
        '/^(.+) cannot be placed on layaway because it uses a recipe\.$/i' => fn($m) => $m[1] . ' ne peut pas être mis en paiement échelonné car il utilise une recette.',
        '/^WhatsApp broadcast prepared for (\d+) customer\(s\)\.$/i' => fn($m) => 'Diffusion WhatsApp préparée pour ' . $m[1] . ' client(s).',
        '/^Birthday tomorrow$/i' => fn($m) => 'Anniversaire demain',
        '/^(\d+) new website order(s?)$/i' => fn($m) => $m[1] . ' nouvelle' . ((int)$m[1] === 1 ? '' : 's') . ' commande' . ((int)$m[1] === 1 ? '' : 's') . ' du site',
    ];
    foreach ($rules as $pattern => $fn) {
        if (preg_match($pattern, $trim, $m)) return $fn($m);
    }
    return null;
}

function smartpos_translate_phrase(string $text, ?string $lang = null, bool $allowDynamic = true): string
{
    $lang = smartpos_current_language($lang);
    if ($lang !== 'fr' || trim($text) === '') return $text;

    $lead = preg_match('/^\s*/u', $text, $m) ? $m[0] : '';
    $trail = preg_match('/\s*$/u', $text, $m) ? $m[0] : '';
    $core = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);

    $map = smartpos_translation_memory();
    if (array_key_exists($core, $map)) return $lead . $map[$core] . $trail;

    $lower = smartpos_translation_memory_lower();
    $lc = function_exists('mb_strtolower')?mb_strtolower($core,'UTF-8'):strtolower($core);
    if (array_key_exists($lc, $lower)) return $lead . $lower[$lc] . $trail;

    if ($allowDynamic) {
        $dynamic = smartpos_translate_dynamic($core, $lang);
        if ($dynamic !== null) return $lead . $dynamic . $trail;
    }
    return $text;
}

function smartpos_translate_html(string $html, ?string $lang = null): string
{
    $lang = smartpos_current_language($lang);
    if ($lang !== 'fr' || $html === '') return $html;

    // Keep JavaScript/CSS untouched. Dynamic JavaScript UI is translated in app.js.
    $blocks = preg_split('/(<script\b[^>]*>.*?<\/script\s*>|<style\b[^>]*>.*?<\/style\s*>)/isu', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
    if ($blocks === false) return $html;

    foreach ($blocks as $bi => &$block) {
        if (preg_match('/^\s*<(script|style)\b/iu', $block)) continue;
        $parts = preg_split('/(<[^>]+>)/su', $block, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) continue;
        foreach ($parts as $pi => &$part) {
            if ($part === '') continue;
            if ($part[0] === '<') {
                // Translate human-facing attributes only; never value/name/href/data ids.
                $part = preg_replace_callback('/\b(placeholder|title|aria-label|data-confirm)=("|\')(.*?)\2/isu', function($m) use ($lang) {
                    $translated = smartpos_translate_phrase(html_entity_decode($m[3], ENT_QUOTES | ENT_HTML5, 'UTF-8'), $lang, true);
                    return $m[1] . '=' . $m[2] . htmlspecialchars($translated, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . $m[2];
                }, $part) ?? $part;
                continue;
            }
            if (!preg_match('/[A-Za-z]/', $part)) continue;
            // Only exact/static translation-memory matches and safe dynamic patterns are changed.
            // Business/product/customer data therefore remains exactly as entered.
            $part = smartpos_translate_phrase($part, $lang, true);
        }
        unset($part);
        $block = implode('', $parts);
    }
    unset($block);
    return implode('', $blocks);
}

function smartpos_translate_response(array $data, ?string $lang = null): array
{
    $lang = smartpos_current_language($lang);
    if ($lang !== 'fr') return $data;
    foreach (['message','error','warning','confirmation'] as $key) {
        if (isset($data[$key]) && is_string($data[$key])) {
            $data[$key] = smartpos_translate_phrase($data[$key], $lang, true);
        }
    }
    return $data;
}

function smartpos_js_translation_payload(?string $lang = null): array
{
    $lang = smartpos_current_language($lang);
    return $lang === 'fr' ? smartpos_translation_memory() : [];
}
