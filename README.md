# Mi Kakebo

A WordPress plugin for tracking personal income and expenses following the **Kakebo** method — the Japanese approach to household budgeting and mindful spending.

The plugin provides a complete frontend budgeting interface through a shortcode, so users can record and review their finances without accessing the WordPress admin dashboard.

## Features

- **Income and expense tracking** with date, amount, category, and an optional note.
- **Kakebo expense categories**:
  - Survival (home, food, health)
  - Leisure / Optional
  - Culture (books, courses, training)
  - Extras / Unforeseen
- **Monthly summary** with total income, total expenses, and available balance.
- **Category breakdown** of expenses for the selected month.
- **Monthly history** with a month filter.
- **Delete entries** directly from the history table.
- **Monthly savings goal**: set a target for the month and see whether the
  balance reached it, was exceeded, or how much is still missing.
- **Monthly reflection**: a free-text note to review what worked and what to
  adjust, saved per month (the Kakebo reflection step).
- **Per-user data**: each user only sees and manages their own entries and goals.
- **Frontend only**: everything runs through a shortcode on any page or post.
- Loads its CSS and JavaScript only on pages that use the shortcode.

## Requirements

- WordPress 5.0 or later (recommended: a current version).
- PHP 7.4 or later.
- Users must be logged in to use the Kakebo.

## Installation

### From a ZIP file

1. Download or clone this repository.
2. Compress the `mi-kakebo` folder into a `.zip` file.
3. In WordPress, go to **Plugins → Add New → Upload Plugin**.
4. Upload the ZIP file and click **Install Now**.
5. Activate the **Mi Kakebo** plugin.

### Manually

1. Clone the repository into your plugins directory:

   ```bash
   cd wp-content/plugins
   git clone https://github.com/jaimeed-jpg/mi-kakebo.git
   ```

2. Activate **Mi Kakebo** from the **Plugins** screen in WordPress.

On activation, the plugin creates the database tables
`{prefix}kakebo_entries` (income and expense records) and
`{prefix}kakebo_monthly_goals` (savings goal and reflection per month).

> **Updating from an earlier version?** The plugin stores its version in the
> `mi_kakebo_version` option and re-runs the schema installer on the first
> request after an update, so new tables are created without reactivating.

## Usage

1. Create or edit a page (or post) where you want the Kakebo to appear.
2. Add the shortcode:

   ```text
   [mi_kakebo]
   ```

3. Publish the page.
4. Visit the page while logged in. You will see:
   - Summary cards for income, expenses, and available balance.
   - Expense totals by Kakebo category.
   - A form to add a new entry.
   - A monthly history table with a month selector and delete actions.
   - A monthly savings goal field plus a reflection note, both saved per month.

The month selector drives the whole view: summary, category totals, history,
savings goal, and reflection all follow the selected month. When you add an
entry for a different month, the selector switches to that month automatically.

If a visitor is not logged in, the shortcode displays a notice with a login link instead of the Kakebo interface.

## How It Works

### Database

Entries are stored in the `{prefix}kakebo_entries` table:

| Column       | Type           | Description                              |
| ------------ | -------------- | ---------------------------------------- |
| `id`         | bigint unsigned | Primary key                              |
| `user_id`    | bigint unsigned | WordPress user who owns the entry        |
| `entry_type` | varchar(20)     | `income` or `expense`                    |
| `category`   | varchar(30)     | Kakebo category key                      |
| `amount`     | decimal(12,2)   | Entry amount                             |
| `entry_date` | date            | Date of the entry                        |
| `note`       | varchar(255)    | Optional description                     |
| `created_at` | datetime        | Creation timestamp                       |

The savings goal and monthly reflection live in `{prefix}kakebo_monthly_goals`,
with one row per user and month:

| Column            | Type           | Description                                  |
| ----------------- | -------------- | -------------------------------------------- |
| `id`              | bigint unsigned | Primary key                                  |
| `user_id`         | bigint unsigned | WordPress user who owns the goal             |
| `month_key`       | char(7)         | Month in `YYYY-MM` format                    |
| `savings_goal`    | decimal(12,2)   | Target savings for that month (default `0`)  |
| `reflection_note` | text            | Optional end-of-month reflection             |
| `updated_at`      | datetime        | Last update timestamp                        |

A unique key on (`user_id`, `month_key`) guarantees a single goal per user and month.

### Endpoints

The month view (entries, summary, category totals, goal, and reflection) is
served by a REST endpoint:

| Route                       | Method | Purpose                                        |
| --------------------------- | ------ | ---------------------------------------------- |
| `mi-kakebo/v1/entries`      | GET    | Entries and totals for a `month` (`YYYY-MM`)   |

Writes still go through `admin-ajax.php`:

| Action                    | Purpose                                |
| ------------------------- | -------------------------------------- |
| `mi_kakebo_add_entry`     | Create a new income or expense         |
| `mi_kakebo_get_entries`   | List entries and monthly summary       |
| `mi_kakebo_delete_entry`  | Delete one of the user's entries       |
| `mi_kakebo_save_goal`     | Save the monthly savings goal and note |

All requests are protected with a WordPress nonce and require an authenticated user.

## Project Structure

```text
mi-kakebo/
├── assets/
│   ├── css/
│   │   └── kakebo.css        # Frontend styles
│   └── js/
│       └── kakebo.js         # Frontend AJAX logic
├── includes/
│   └── db.php                # Database table creation
├── public/
│   └── kakebo-view.php       # Shortcode view template
├── mi-kakebo.php             # Main plugin file, shortcode, AJAX handlers
├── LICENSE
└── README.md
```

## Security

- AJAX requests are validated with `check_ajax_referer()`.
- The REST endpoint uses a permission callback and the `X-WP-Nonce` header.
- Input is sanitized before use.
- Database queries use `$wpdb->prepare()`.
- Every read, write, and delete is scoped to the current user's `user_id`.

## Contributing

Issues and pull requests are welcome.

1. Fork the repository.
2. Create a feature branch:

   ```bash
   git checkout -b feature/my-feature
   ```

3. Commit your changes:

   ```bash
   git commit -m "Add my feature"
   ```

4. Push the branch:

   ```bash
   git push origin feature/my-feature
   ```

5. Open a pull request.

## License

This project is licensed under the **MIT License**. See the [LICENSE](LICENSE) file for details.

## Author

**Jaime Alvarez**

- GitHub: [@jaimeed-jpg](https://github.com/jaimeed-jpg)
