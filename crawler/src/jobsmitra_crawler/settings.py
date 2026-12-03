from jobsmitra_crawler.config.settings import get_settings

BOT_NAME = "jobsmitra_crawler"
SPIDER_MODULES = ["jobsmitra_crawler.spiders"]
NEWSPIDER_MODULE = "jobsmitra_crawler.spiders"
ROBOTSTXT_OBEY = True
CONCURRENT_REQUESTS = get_settings().crawler_concurrency
DOWNLOAD_TIMEOUT = get_settings().crawler_request_timeout
RETRY_TIMES = get_settings().crawler_max_retries
USER_AGENT = get_settings().crawler_user_agent
TELNETCONSOLE_ENABLED = False
