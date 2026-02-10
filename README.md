# CreationLabs - Wise2Sync Magento 2 Modules

Automates product import, updates, and synchronization between Wise2Sync and Magento 2.

This repository contains Magento 2 modules developed by **CreationLabs - Wise2Sync**, including:

- WiseXml
- WiseXmlExport
- WiseXmlImport

---

## 🔧 Manual Installation Instructions

To install these modules on a client's Magento 2 instance:

### 1. Create the `CreationLabs` folder

In the Magento root directory, run:

```bash
mkdir -p app/code/CreationLabs
```

---

### 2. Download the repository as ZIP

- Click **"Download ZIP"** from this repository (Bitbucket/GitHub).
- Extract the archive on your computer.

---

### 3. Copy module folders

From the extracted folder, **copy only the following directories** to the Magento instance:

- `WiseXml/`
- `WiseXmlExport/`
- `WiseXmlImport/`

> ⚠️ **Note:** You only need to copy the module folders.  
> Do **not** copy files like `README.md`, `.gitignore`, or any other repository metadata into the client's Magento instance.

After copying, the Magento2 app folder should look like:

```
app/code/CreationLabs/
├── WiseXml/
├── WiseXmlExport/
└── WiseXmlImport/
```

---

### 4. Run Magento upgrade commands

```bash
php bin/magento setup:upgrade
php bin/magento setup:di:compile
php bin/magento setup:static-content:deploy -f   # Only required in production mode
php bin/magento cache:flush
php bin/magento indexer:reindex
```

---
### 5. Verify installation

Run:
```bash
php bin/magento module:status | grep CreationLabs
```
You should see the following modules listed as enabled:
```
CreationLabs_WiseXml
CreationLabs_WiseXmlExport
CreationLabs_WiseXmlImport
```

---
## ✅ Done!

The modules are now installed and ready to use.


## 🧪 Testing

| Command                                                                | Description                                                                                    | Example                    |
|------------------------------------------------------------------------|------------------------------------------------------------------------------------------------|----------------------------|
| Import:                                                                |
| `php bin/magento queue:consumers:start wisexmlimport.downloadimages &` | Enables background image uploading                                                             |                            |
| `php bin/magento wise:export:cron:run`                                 | Run cron                                                                                       |                            |
| `php bin/magento wise:export:task:kill-dead`                           | Kill dead export tasks                                                                         |                            |
| `php bin/magento wise:export:task:run-all`                             | Run scheduled export tasks                                                                     |                            |
| `php bin/magento wise:export:task:schedule-all`                        | Schedule export tasks                                                                          |                            |
| `php bin/magento wise:export:task:schedule-now`                        | Schedule export task now                                                                       |                            |
| `php bin/magento wise:export:profile:run`                              | Kill currently running tasks and run given profile                                             | `php bin/magento w:e:pr 1` |
| `php bin/magento wise:export:unflag`                                   | Remove WiseXML export flag                                                                     |                            |
| `php bin/magento wise:image:clear`                                     | Remove Wise2Sync images for import from `creationlabs_wisexml_images` table and `media/import` |                            |
| `php bin/magento wise:image:run`                                       | Run Wise2Sync image downloader for the given exporter IDs                                      |                            |
| `php bin/magento wise:image:unflag`                                    | Remove Wise2Sync image downloader flag                                                         |                            |
| `php bin/magento wise:import:profile:run`                              | `[w:i:pr]` Kill currently running tasks and run given profile                                  | `php bin/magento w:i:pr 2` |
| `php bin/magento wise:import:run`                                      | `[w:i:r]` Run scheduled import task by ID                                                      |                            |
| `php bin/magento wise:import:run-scheduled`                            | `[w:i:rs]` Run scheduled import tasks                                                          |                            |
| `php bin/magento wise:import:schedule`                                 | `[w:i:s]` Schedule all import tasks                                                            |                            |
| `php bin/magento wise:import:schedule-now`                             | `[w:i:sn]` Schedule given import profile                                                       |                            |
| `php bin/magento wise:import:unflag`                                   | Remove Wise2Sync import flag                                                                   |                            |
| `php bin/magento wise:product:disable`                                 | Disable old Wise2Sync products                                                                 |                            |
| `php bin/magento wise:product:remove`                                  | Remove Wise2Sync products                                                                      |                            |
| `php bin/magento wise:category:clear`                                  | Remove ALL categories, Use this only for testing, after all products are removed.              |                            |
| `php bin/magento deploy:mode:show`                                     | Check if magento dev or prod                                                                   |                            |
