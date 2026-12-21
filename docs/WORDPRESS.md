# WordPress-тема Prime Encounters

Тема лежит в `wp-theme/prime-encounters/`, готовый архив — `prime-encounters-theme.zip` в корне репозитория.
Без конструктора страниц, без обязательных плагинов. Проверена на локальном WordPress 6.9 + PHP 8.3.

## Как собирать тему
Тема генерируется из статической вёрстки (источник правды — `src/`, `css/`, `js/`, `assets/`):
```
python3 build.py          # статика
python3 build_theme.py    # шаблоны PHP + копия css/js/assets в тему
cd wp-theme && zip -qr ../prime-encounters-theme.zip prime-encounters
```
Вручную написаны (генератор их не трогает): `functions.php`, `inc/*`, `css/wp.css`, `style.css`.
Шаблоны (`header.php`, `footer.php`, `front-page.php`, `home.php`, `single.php`, `page.php`, `template-parts/*`, `content/*`) создаются генератором — правки вносить в `src/` или в `build_theme.py`.

## Установка (cPanel)
1. WordPress: Softaculous → установить в корень домена. Язык English, имя админа не `admin`, пароль длинный.
2. Внешний вид → Темы → Добавить → Загрузить `prime-encounters-theme.zip` → Активировать.
3. При активации тема один раз сама: ставит название и подзаголовок (English), закрывает комментарии, включает ссылки вида `/название/`, удаляет демо-записи WordPress, создаёт страницы Home, Articles, Privacy Policy, Cookie Policy, Terms of Service, назначает главную и страницу статей, создаёт статью Luxury Without Ownership (опубликована) и ещё 5 черновиков.
4. Настройки → Prime Encounters: почта, соцсети, SEO главной, фото слайдера (отдельно для компьютера и телефона).
5. Настройки → Общие: проверить Site Address (https) и часовой пояс.

## Что где редактируется
| Что | Где |
|---|---|
| Статьи | Записи (картинка записи = превью в списке; «Square cover» — квадратная обложка в статье; блок SEO под текстом) |
| Юридические страницы | Страницы (поле «Отрывок» = строка «Last updated»; блок SEO) |
| Фото первого экрана | Настройки → Prime Encounters (отдельные фото для компьютера и телефона) |
| Почта, соцсети, SEO главной | Настройки → Prime Encounters |
| Тексты главной (Introduction, Travel, Portfolios, FAQ) | пока в шаблоне `front-page.php` и `inc/data.php` (FAQ); менять через разработчика |

## SEO, что уже сделано
Title и description для каждой страницы, canonical, Open Graph и Twitter, JSON-LD (Organization, WebSite, FAQPage, Article, BreadcrumbList, CollectionPage), `lang="en-GB"`, `wp-sitemap.xml` (записи и страницы), `robots.txt` со ссылкой на карту сайта, страницы вложений и авторов перенаправляются, 404 с noindex, один `<h1>` на страницу, alt у картинок.
После запуска: отправить `https://primeencounters.com/wp-sitemap.xml` в Google Search Console и Bing Webmaster.

## Формы
Заявка и подписка уходят письмом (admin-ajax, защита: скрытое поле и лимит 8 запросов в час с одного IP). Данные в базе WordPress не хранятся. Если письма не доходят, поставить SMTP-плагин (например, WP Mail SMTP) и указать почту домена. Для рассылки (EmailOctopus) есть хук `pe_new_subscriber`.

## Известные места «до запуска»
- В юридических текстах и в alt одной картинки статьи всё ещё «BankModels» (ждём решения клиента).
- Тексты-заглушки («Pictures can only be shared after…») в блоках Articles и FAQ: заменить на уникальные.
- 5 статей-черновиков без текста: опубликовать только после написания.
- Шрифты подключаются с Google Fonts. Для клиентов из ЕС лучше разместить их на своём сервере (GDPR).
- Защита (двухфакторный вход, WAF, ограничение входа) пока не включена, по договорённости.
