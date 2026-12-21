# Автоматическая выкладка темы на хостинг (cPanel + GitHub)

Идея: хостинг сам забирает код с GitHub (репозиторий публичный, пароли не нужны) и копирует тему в WordPress.
Я пушу правки в `main`, через несколько минут они на сайте. Доступ к хостингу из облачной среды не нужен.
Настройка делается один раз, человеком, в cPanel.

## Шаг 1. Установить WordPress
cPanel → Softaculous Apps Installer → WordPress → Install.
- Протокол: https:// (если SSL уже есть), домен primeencounters.com, папка пустая (корень сайта).
- Язык: English. Название сайта: Prime Encounters.
- Имя администратора НЕ `admin`, пароль длинный (сохранить в менеджере паролей).
- Плагины и темы из Softaculous не ставить.

## Шаг 2. Клонировать репозиторий
cPanel → Git™ Version Control → Create.
- Clone a Repository: включить.
- Clone URL: `https://github.com/antonbychkow-beep/bankmodels.git`
- Repository Path: `repositories/bankmodels`
- Create. Дождаться окончания клонирования.

Если пункта Git Version Control в панели нет: написать поддержке хостинга «please enable Git Version Control for the account».

## Шаг 3. Первая выкладка темы
cPanel → Terminal выполнить:
```bash
mkdir -p ~/public_html/wp-content/themes/prime-encounters
cd ~/repositories/bankmodels && git pull -q origin main && cp -R wp-theme/prime-encounters/. ~/public_html/wp-content/themes/prime-encounters/
```
Затем в админке WordPress: Внешний вид → Темы → Prime Encounters → Активировать (при активации тема сама создаёт страницы, настройки и первую статью).

## Шаг 4. Автообновление (каждые 5 минут)
cPanel → Cron Jobs → Add New Cron Job.
- Common Settings: Once Per Five Minutes (`*/5 * * * *`)
- Command:
```bash
cd $HOME/repositories/bankmodels && git pull -q origin main && cp -R wp-theme/prime-encounters/. $HOME/public_html/wp-content/themes/prime-encounters/ >/dev/null 2>&1
```
Если WordPress стоит не в корне домена, заменить `public_html` на нужную папку.

## Шаг 5. Доступ для правок содержимого (по желанию)
WordPress → Пользователи → Добавить: отдельный пользователь с ролью Editor (не Administrator).
Профиль этого пользователя → Application Passwords → создать пароль «Claude». Ввести его в защищённую форму сессии (не в чат). Отозвать можно в любой момент той же кнопкой.

## Что проверить после
- Главная, /articles/, статья, юридические страницы открываются.
- Настройки → Постоянные ссылки: «Название записи».
- Settings → Prime Encounters: почта, соцсети, фото первого экрана.
- Отправить пробную заявку из формы: письмо должно прийти. Если нет, поставить SMTP-плагин.
- Отправить `https://primeencounters.com/wp-sitemap.xml` в Google Search Console.
