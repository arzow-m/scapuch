{**
 * Journal index: React mount + window.__OJS_HOME_DATA__ (served from this plugin's dist/).
 *}
{include file="frontend/components/header.tpl" pageTitleTranslated=$currentJournal->getLocalizedName()}

<div class="page_index_journal">
	{call_hook name="Templates::Index::journal"}
	<div id="root"></div>
</div><!-- .page -->

{assign var=issueIdentification value=""}
{assign var=issuePublishedLabel value=""}
{assign var=issueYear value=""}
{assign var=issueVolume value=""}
{assign var=issueNumber value=""}
{if $issue}
	{assign var=issueIdentification value=$issue->getIssueIdentification()|strip_unsafe_html}
	{assign var=issuePublishedLabel value=$issue->getDatePublished()|date_format:$dateFormatShort}
	{assign var=issueYear value=$issue->getYear()}
	{assign var=issueVolume value=$issue->getVolume()}
	{assign var=issueNumber value=$issue->getNumber()}
{/if}

<link rel="stylesheet" href="{$baseUrl|escape}/plugins/generic/reactJournalHome/dist/journal-home.css">
<script>
window.__OJS_HOME_DATA__ = {
	siteName: '{$currentJournal->getLocalizedName()|strip_unsafe_html|escape:"javascript"}',
	tabs: ['Current', 'Archives', 'About'],
	submitUrl: '{url page="about" op="submissions"}',
	guidelinesUrl: '{url page="about" op="submissions"}',
	userMenuLabel: '{translate key="navigation.login"}',
	userMenuItems: [
		{ label: '{translate key="navigation.login"}', url: '{url page="login"}' },
		{ label: '{translate key="user.register"}', url: '{url page="user" op="register"}' }
	],
	hero: {
		title: '{$currentJournal->getLocalizedName()|strip_unsafe_html|escape:"javascript"}',
		description: '{$currentContext->getLocalizedData("description")|strip_unsafe_html|escape:"javascript"}',
		primaryCtaLabel: '{translate key="submission.submit"}',
		secondaryCtaLabel: '{translate key="about.submissions"}',
		stats: [
			{ value: '{$issueSeries|default:""|escape:"javascript"}', sub: '{translate key="journal.currentIssue"}' },
			{ value: 'OA', sub: '{translate key="reader.openAccess"}' },
			{ value: '{$numAnnouncementsHomepage|default:0|escape:"javascript"}', sub: '{translate key="announcement.announcements"}' }
		]
	},
	currentIssue: {
		identification: '{$issueIdentification|default:"Current Issue"|escape:"javascript"}',
		metaLine: '{$publishedSubmissions|@count|default:0|escape:"javascript"} articles',
		publishedLabel: '{$issuePublishedLabel|default:""|escape:"javascript"}'
	},
	articles: [
		{foreach from=$publishedSubmissions item=section name=sections}
			{foreach from=$section.articles item=article name=articles}
				{assign var=publication value=$article->getCurrentPublication()}
				{assign var=articlePath value=$publication->getData('urlPath')|default:$article->getId()}
				{capture assign=articleUrl}{url page="article" op="view" path=$articlePath}{/capture}
				{
					id: '{$article->getId()|escape:"javascript"}',
					category: '{$section.title|default:"Article"|escape:"javascript"}',
					title: '{$publication->getLocalizedTitle()|strip_unsafe_html|escape:"javascript"}',
					authors: '{$publication->getAuthorString($authorUserGroups)|escape:"javascript"}',
					abstract: '{$publication->getLocalizedAbstract()|strip_unsafe_html|escape:"javascript"}',
					doi: '{$publication->getData("doi")|default:""|escape:"javascript"}',
					pages: '{$publication->getData("pages")|default:""|escape:"javascript"}',
					tags: [],
					url: '{$articleUrl|escape:"javascript"}'
				}{if !$smarty.foreach.sections.last || !$smarty.foreach.articles.last},{/if}
			{/foreach}
		{/foreach}
	],
	archives: [
		{
			year: '{$issueYear|escape:"javascript"}',
			issues: [
				{
					vol: '{$issueVolume|escape:"javascript"}',
					num: '{$issueNumber|escape:"javascript"}',
					title: '{$issueIdentification|escape:"javascript"}',
					count: '{$publishedSubmissions|@count|default:0|escape:"javascript"}',
					url: '{url page="issue" op="archive"}'
				}
			]
		}
	],
	about: {
		heading: '{translate key="about.aboutContext"}',
		description: '{$currentContext->getLocalizedData("description")|strip_unsafe_html|escape:"javascript"}',
		stats: [
			{ value: '{$currentJournal->getData("onlineIssn")|default:"-"|escape:"javascript"}', label: 'ISSN Online' },
			{ value: '{$currentJournal->getData("printIssn")|default:"-"|escape:"javascript"}', label: 'ISSN Print' }
		]
	},
	teamMembers: [],
	footer: {
		description: '{$currentContext->getLocalizedData("description")|strip_unsafe_html|escape:"javascript"}',
		issn: 'ISSN {$currentJournal->getData("onlineIssn")|default:""|escape:"javascript"}',
		navigateLinks: [
			{ label: '{translate key="journal.currentIssue"}', url: '{url page="issue" op="current"}' },
			{ label: '{translate key="navigation.archives"}', url: '{url page="issue" op="archive"}' },
			{ label: '{translate key="about.aboutContext"}', url: '{url page="about"}' },
			{ label: '{translate key="about.submissions"}', url: '{url page="about" op="submissions"}' }
		],
		policyLinks: [
			{ label: '{translate key="about.submissions"}', url: '{url page="about" op="submissions"}' },
			{ label: '{translate key="about.editorialPolicies"}', url: '{url page="about" op="editorialPolicies"}' },
			{ label: '{translate key="about.contact"}', url: '{url page="about" op="contact"}' }
		],
		copyright: '{$currentJournal->getLocalizedName()|strip_unsafe_html|escape:"javascript"}'
	}
};
</script>
<script type="module" src="{$baseUrl|escape}/plugins/generic/reactJournalHome/dist/journal-home.js"></script>

{include file="frontend/components/footer.tpl"}
