# API summary backlog

The reference rebuild identified 71 types with an empty summary in the search index. Add the opening sentence to the type’s PHPDoc block in its source repository, regenerate the reference, and remove the entry once its summary appears in search.

## First pass

Start with bootstrapping a library, handling an HTTP request and reporting validation errors.

- [Orpheus\Service\ApplicationKernel](../html/classes/Orpheus-Service-ApplicationKernel.html)
- [Orpheus\Core\AbstractOrpheusLibrary](../html/classes/Orpheus-Core-AbstractOrpheusLibrary.html)
- [Orpheus\Composer\OrpheusPlugin](../html/classes/Orpheus-Composer-OrpheusPlugin.html)
- [Orpheus\InputController\HttpController\HttpController](../html/classes/Orpheus-InputController-HttpController-HttpController.html)
- [Orpheus\InputController\HttpController\HttpRequest](../html/classes/Orpheus-InputController-HttpController-HttpRequest.html)
- [Orpheus\InputController\HttpController\HttpResponse](../html/classes/Orpheus-InputController-HttpController-HttpResponse.html)
- [Orpheus\Publisher\Validation\Validation](../html/classes/Orpheus-Publisher-Validation-Validation.html)
- [Orpheus\Publisher\Validation\ValidationError](../html/classes/Orpheus-Publisher-Validation-ValidationError.html)

## orpheus-cache

- [Orpheus\Cache\Controller\CacheClearCliController](../html/classes/Orpheus-Cache-Controller-CacheClearCliController.html)
- [Orpheus\Cache\Controller\CacheListCliController](../html/classes/Orpheus-Cache-Controller-CacheListCliController.html)
- [Orpheus\Cache\Service\CacheService](../html/classes/Orpheus-Cache-Service-CacheService.html)

## orpheus-core

- [Orpheus\Core\OrpheusCoreLibrary](../html/classes/Orpheus-Core-OrpheusCoreLibrary.html)
- [Orpheus\Exception\CompilerException](../html/classes/Orpheus-Exception-CompilerException.html)
- [Orpheus\Formatter\FileFormatable](../html/classes/Orpheus-Formatter-FileFormatable.html)
- [Orpheus\Formatter\PhpCompiledArrayFileFormatter](../html/classes/Orpheus-Formatter-PhpCompiledArrayFileFormatter.html)
- [Orpheus\Php\ArrayAggregate](../html/classes/Orpheus-Php-ArrayAggregate.html)
- [Orpheus\Service\OrpheusPhpCompiler](../html/classes/Orpheus-Service-OrpheusPhpCompiler.html)

## orpheus-entitydescriptor

- [Orpheus\EntityDescriptor\Controller\UpgradeDatabaseCliController](../html/classes/Orpheus-EntityDescriptor-Controller-UpgradeDatabaseCliController.html)
- [Orpheus\EntityDescriptor\Entity\EntityMetadata](../html/classes/Orpheus-EntityDescriptor-Entity-EntityMetadata.html)
- [Orpheus\EntityDescriptor\Exception\InvalidTypeFormat](../html/classes/Orpheus-EntityDescriptor-Exception-InvalidTypeFormat.html)
- [Orpheus\EntityDescriptor\OrpheusEntityDescriptorLibrary](../html/classes/Orpheus-EntityDescriptor-OrpheusEntityDescriptorLibrary.html)
- [Orpheus\Time\Date](../html/classes/Orpheus-Time-Date.html)
- [Orpheus\Time\DateTime](../html/classes/Orpheus-Time-DateTime.html)

## orpheus-initernationalization

- [Orpheus\Initernationalization\Controller\TranslationBuildCliController](../html/classes/Orpheus-Initernationalization-Controller-TranslationBuildCliController.html)
- [Orpheus\Initernationalization\Provider\AbstractTranslationProvider](../html/classes/Orpheus-Initernationalization-Provider-AbstractTranslationProvider.html)
- [Orpheus\Initernationalization\Provider\IniTranslationProvider](../html/classes/Orpheus-Initernationalization-Provider-IniTranslationProvider.html)
- [Orpheus\Initernationalization\Provider\YamlTranslationProvider](../html/classes/Orpheus-Initernationalization-Provider-YamlTranslationProvider.html)
- [Orpheus\Initernationalization\TranslationService](../html/classes/Orpheus-Initernationalization-TranslationService.html)

## orpheus-inputcontroller

- [Orpheus\Authentication\AbstractAuthentication](../html/classes/Orpheus-Authentication-AbstractAuthentication.html)
- [Orpheus\Authentication\AuthenticationManager](../html/classes/Orpheus-Authentication-AuthenticationManager.html)
- [Orpheus\Authentication\HeaderAuthentication](../html/classes/Orpheus-Authentication-HeaderAuthentication.html)
- [Orpheus\Authentication\HttpAuthentication](../html/classes/Orpheus-Authentication-HttpAuthentication.html)
- [Orpheus\Authentication\OrpheusAuthenticationManager](../html/classes/Orpheus-Authentication-OrpheusAuthenticationManager.html)
- [Orpheus\Authentication\SessionAuthentication](../html/classes/Orpheus-Authentication-SessionAuthentication.html)
- [Orpheus\Controller\DelayedPageController](../html/classes/Orpheus-Controller-DelayedPageController.html)
- [Orpheus\Controller\EmptyDefaultCliController](../html/classes/Orpheus-Controller-EmptyDefaultCliController.html)
- [Orpheus\Controller\EmptyDefaultHttpController](../html/classes/Orpheus-Controller-EmptyDefaultHttpController.html)
- [Orpheus\Controller\RedirectController](../html/classes/Orpheus-Controller-RedirectController.html)
- [Orpheus\Controller\ResourceController](../html/classes/Orpheus-Controller-ResourceController.html)
- [Orpheus\Controller\StaticPageController](../html/classes/Orpheus-Controller-StaticPageController.html)
- [Orpheus\DataType\AbstractType](../html/classes/Orpheus-DataType-AbstractType.html)
- [Orpheus\DataType\BooleanType](../html/classes/Orpheus-DataType-BooleanType.html)
- [Orpheus\DataType\FileType](../html/classes/Orpheus-DataType-FileType.html)
- [Orpheus\DataType\IntegerType](../html/classes/Orpheus-DataType-IntegerType.html)
- [Orpheus\DataType\StringType](../html/classes/Orpheus-DataType-StringType.html)
- [Orpheus\InputController\AbstractController](../html/classes/Orpheus-InputController-AbstractController.html)
- [Orpheus\InputController\CliController\CliArgument](../html/classes/Orpheus-InputController-CliController-CliArgument.html)
- [Orpheus\InputController\CliController\CliController](../html/classes/Orpheus-InputController-CliController-CliController.html)
- [Orpheus\InputController\CliController\CliRequest](../html/classes/Orpheus-InputController-CliController-CliRequest.html)
- [Orpheus\InputController\CliController\CliResponse](../html/classes/Orpheus-InputController-CliController-CliResponse.html)
- [Orpheus\InputController\Exception\ForceResponseException](../html/classes/Orpheus-InputController-Exception-ForceResponseException.html)
- [Orpheus\InputController\HttpController\FileHttpResponse](../html/classes/Orpheus-InputController-HttpController-FileHttpResponse.html)
- [Orpheus\InputController\HttpController\HtmlHttpResponse](../html/classes/Orpheus-InputController-HttpController-HtmlHttpResponse.html)
- [Orpheus\InputController\HttpController\JsonHttpResponse](../html/classes/Orpheus-InputController-HttpController-JsonHttpResponse.html)
- [Orpheus\InputController\HttpController\LocalFileHttpResponse](../html/classes/Orpheus-InputController-HttpController-LocalFileHttpResponse.html)
- [Orpheus\InputController\InputRequest](../html/classes/Orpheus-InputController-InputRequest.html)
- [Orpheus\InputController\Locale\LocaleRouting](../html/classes/Orpheus-InputController-Locale-LocaleRouting.html)
- [Orpheus\InputController\OutputResponse](../html/classes/Orpheus-InputController-OutputResponse.html)
- [Orpheus\Service\SecurityService](../html/classes/Orpheus-Service-SecurityService.html)

## orpheus-publisher

- [Orpheus\Publisher\OrpheusPublisherLibrary](../html/classes/Orpheus-Publisher-OrpheusPublisherLibrary.html)
- [Orpheus\Publisher\Transaction\TransactionOperation](../html/classes/Orpheus-Publisher-Transaction-TransactionOperation.html)

## orpheus-rest

- [Orpheus\EntityDescriptor\User\UserApiConnectible](../html/classes/Orpheus-EntityDescriptor-User-UserApiConnectible.html)

## orpheus-sqladapter

- [Orpheus\Pdo\PdoErrorAnalyzer](../html/classes/Orpheus-Pdo-PdoErrorAnalyzer.html)
- [Orpheus\Pdo\PdoMySqlPermissionAnalyzer](../html/classes/Orpheus-Pdo-PdoMySqlPermissionAnalyzer.html)
- [Orpheus\Pdo\PdoMysqlErrorAnalyzer](../html/classes/Orpheus-Pdo-PdoMysqlErrorAnalyzer.html)
- [Orpheus\Pdo\PdoPermissionAnalyzer](../html/classes/Orpheus-Pdo-PdoPermissionAnalyzer.html)
- [Orpheus\SqlRequest\Facet\FieldListFacet](../html/classes/Orpheus-SqlRequest-Facet-FieldListFacet.html)
- [Orpheus\SqlRequest\Facet\WhereFacet](../html/classes/Orpheus-SqlRequest-Facet-WhereFacet.html)

## orpheus-webtools

- [Orpheus\WebTools\Controller\AbstractOpenSslCliController](../html/classes/Orpheus-WebTools-Controller-AbstractOpenSslCliController.html)
- [Orpheus\WebTools\Controller\OpenSslEncryptionComparisonCliController](../html/classes/Orpheus-WebTools-Controller-OpenSslEncryptionComparisonCliController.html)
- [Orpheus\WebTools\Controller\OpenSslEncryptionListCliController](../html/classes/Orpheus-WebTools-Controller-OpenSslEncryptionListCliController.html)
