<?php

/**
 * @brief TemplateHelper, a plugin for Dotclear 2
 *
 * @package Dotclear
 * @subpackage Plugins
 *
 * @author Franck Paul and contributors
 *
 * @copyright Franck Paul contact@open-time.net
 * @copyright GPL-2.0 https://www.gnu.org/licenses/gpl-2.0.html
 */

declare(strict_types=1);

namespace Dotclear\Plugin\TemplateHelper;

use ArrayObject;
use Closure;
use Dotclear\App;
use Dotclear\Exception\TemplateException;
use Exception;
use ReflectionClass;
use ReflectionFunction;
use ReflectionMethod;

class Code
{
    /**
     * Gets the PHP code of a template tag (block) using the given method code.
     *
     * In the given method code, the string content, array filter's params and string current template's tag, if used,
     * must be the three last arguments
     *
     * @param      string|Closure|list{0:string|object, 1:string}   $method     The fully qualified method name
     * @param      array<int, mixed>                                $variables  The variables
     * @param      array<string, mixed>|\ArrayObject<string, mixed> $attr       The template tag attributes
     * @param      string                                           $content    The content (for block template tags)
     * @param      bool                                             $php_tags   True if the code should be given within start/end php tags
     *
     * @throws     TemplateException
     */
    // @phpstan-ignore missingType.callable
    public static function getPHPTemplateBlockCode(
        string|Closure|array $method,
        array $variables = [],
        string $content = '',
        array|ArrayObject $attr = [],
        bool $php_tags = true,
    ): string {
        return self::getPHPCode(
            $method,
            [
                ...$variables,
                $content,
                App::frontend()->template()->getFiltersParams($attr),
                App::frontend()->template()->getCurrentTag(),
            ],
            $php_tags,
        );
    }

    /**
     * Gets the PHP code of a template tag (value) using the given method code.
     *
     * In the given method code, the array filter's params and string current template's tag, if used,
     * must be the two last arguments
     *
     * @param      string|Closure|list{0:string|object, 1:string}   $method     The fully qualified method name
     * @param      array<int, mixed>                                $variables  The variables
     * @param      array<string, mixed>|\ArrayObject<string, mixed> $attr       The template tag attributes
     * @param      bool                                             $php_tags   True if the code should be given within start/end php tags
     *
     * @throws     TemplateException
     */
    // @phpstan-ignore missingType.callable
    public static function getPHPTemplateValueCode(
        string|Closure|array $method,
        array $variables = [],
        array|ArrayObject $attr = [],
        bool $php_tags = true,
    ): string {
        return self::getPHPCode(
            $method,
            [
                ...$variables,
                App::frontend()->template()->getFiltersParams($attr),
                App::frontend()->template()->getCurrentTag(),
            ],
            $php_tags,
        );
    }

    /**
     * Gets the PHP code of the given method.
     *
     * @param      string|Closure|list{0:string|object, 1:string}   $method     The fully qualified method name
     * @param      array<int, mixed>                                $variables  The variables
     * @param      bool                                             $php_tags   True if the code should be given within start/end php tags
     *
     * @throws     TemplateException
     */
    // @phpstan-ignore missingType.callable
    public static function getPHPCode(
        string|Closure|array $method,
        array $variables = [],
        bool $php_tags = true
    ): string {
        $return = fn (string $code): string => ($php_tags ? '<?php ' : '') . $code . ($php_tags ? ' ?>' : '');

        $code = '';

        try {
            // Get PHP code of corresponding template code method
            if (is_string($method)) {
                // Method should be given as '<class>::<function>'
                if (!str_contains($method, '::')) {
                    if (App::config()->debugMode() || App::config()->devMode()) {
                        throw new TemplateException('Error processing the template code for ' . self::callableName($method) . ' (unable to get class of given method)');
                    }

                    return '';
                }

                [$class, $function] = explode('::', $method);
                if ($class === '' || $function === '') {
                    if (App::config()->debugMode() || App::config()->devMode()) {
                        throw new TemplateException('Error processing the template code for ' . self::callableName($method) . ' (unable to get class of given method)');
                    }

                    return $return('');
                }
            } elseif (is_array($method)) {
                // Method should be given as an array of 2 items: class (string or object = class instance), function (string)
                [$class, $function] = $method;
                if ((is_string($class) && $class === '') || is_null($function) || $function === '') {   // @phpstan-ignore function.impossibleType
                    if (App::config()->debugMode() || App::config()->devMode()) {
                        throw new TemplateException('Error processing the template code for ' . self::callableName($method) . ' (unable to get class of given method)');
                    }

                    return $return('');
                }
            } else {
                // Method should be a first class closure as class::function(...)
                $reflectionFunction = new ReflectionFunction($method);
                $class              = $reflectionFunction->getNamespaceName();
                $function           = $reflectionFunction->getShortName();
                if ($class === '') {
                    $class = $reflectionFunction->getClosureScopeClass();
                    if (!$class instanceof ReflectionClass) {
                        if (App::config()->debugMode() || App::config()->devMode()) {
                            throw new TemplateException('Error processing the template code for ' . self::callableName($method) . ' (unable to get class of given method)');
                        }

                        return $return('');
                    }

                    $class = $class->getName();
                }
            }

            $reflectionMethod = new ReflectionMethod($class, $function);

            $filename = $reflectionMethod->getFileName();
            if ($filename === false) {
                if (App::config()->debugMode() || App::config()->devMode()) {
                    throw new TemplateException('Error processing the template code for ' . self::callableName($method) . ' (unable to get source file)');
                }

                return $return('');
            }

            $start_line = (int) $reflectionMethod->getStartLine() - 1; // it's actually - 1, otherwise we wont get the function() block
            $end_line   = $reflectionMethod->getEndLine();

            if (
                $start_line  === -1
                || $end_line === false
                || ($end_line - $start_line) <= 0
            ) {
                if (App::config()->debugMode() || App::config()->devMode()) {
                    throw new TemplateException('Error processing the template code for ' . self::callableName($method) . ' (unable to get source file lines range)');
                }

                return $return('');
            }

            $source = file($filename);
            if ($source === false) {
                if (App::config()->debugMode() || App::config()->devMode()) {
                    throw new TemplateException('Error processing the template code for ' . self::callableName($method) . ' (unable to read source file)');
                }

                return $return('');
            }

            $source = array_slice($source, $start_line, $end_line - $start_line);

            // Remove every line ending with // @phpcode-remove
            $source = array_filter($source, fn (string $line): bool => !str_ends_with($line, '// @phpcode-remove' . "\n"));

            // Remove every line ending with // @phpcode-ignore
            $source = array_filter($source, fn (string $line): bool => !str_ends_with($line, '// @phpcode-ignore' . "\n"));

            // Remove every line ending with (phpcode-remove), useful for phpstan comments
            $source = array_filter($source, fn (string $line): bool => !str_ends_with($line, ' (phpcode-remove)' . "\n"));

            $body = trim(implode('', $source));

            // Extract core code of method (excluding signature)
            $matches = [];
            $core    = preg_match('/{(.*)}/ms', $body, $matches);
            if ($core !== false) {
                if ($core === 0) {
                    if (App::config()->debugMode() || App::config()->devMode()) {
                        throw new TemplateException('Error processing the template code for ' . self::callableName($method) . ' (method code empty)');
                    }

                    return $return('');
                }

                $body = $matches[1];

                if ($variables !== []) {
                    // Replace static variables (values given in parameters of this helper) by their values
                    $parameters = $reflectionMethod->getParameters();
                    if (count($parameters) > count($variables)) {
                        if (App::config()->debugMode() || App::config()->devMode()) {
                            throw new TemplateException('Error processing the template code for ' . self::callableName($method) . ' (not enough values given)');
                        }

                        return $return($code);
                    }

                    // Get values for variables replacement
                    $replacements = [];
                    $curlybraces  = [];
                    $index        = 0;
                    foreach ($parameters as $parameter) {
                        $value  = $variables[$index];
                        $direct = str_ends_with($parameter->name, '_HTML') || str_ends_with($parameter->name, '_CODE');
                        if (!$direct) {
                            $type = $parameter->getType();
                            if ((string) $type === 'ArrayObject') {
                                $value = $value instanceof ArrayObject ? $value->getArrayCopy() : $value;
                            }
                        }

                        if ($direct) {
                            // Allow string or numeric value for direct replacement
                            $replacement = is_string($value) || is_numeric($value) ? (string) $value : '';
                        } else {
                            $replacement = var_export($value, true);
                        }

                        if ($direct) {
                            // In this case we may have code like {$var_HTML} or {$var_CODE} which should not keep the {} after replacement
                            $curlybraces['{$' . $parameter->name . '}'] = $replacement;
                        }

                        $replacements[$parameter->name] = $replacement;
                        $index++;
                    }

                    if ($replacements !== []) {
                        if ($curlybraces !== []) {
                            // Start by replacing {$var_HTML} or {$var_CODE} by their direct value
                            $pattern = '/(' . implode('|', array_map(
                                static fn (string $name): string => preg_quote($name, '/'),
                                array_keys($curlybraces),
                            )) . ')(?![a-zA-Z0-9_\x7f-\xff])/';

                            $body = preg_replace_callback(
                                $pattern,
                                static fn (array $matches): string => $curlybraces[$matches[1]],
                                $body,
                            );

                            if ($body === null) {
                                if (App::config()->debugMode() || App::config()->devMode()) {
                                    throw new TemplateException('Error processing the template code for ' . self::callableName($method) . ' (unable to replace curly braced variables)');
                                }

                                return $return('');
                            }
                        }

                        // Replace standard variables
                        $pattern = '/\$(' . implode('|', array_map(
                            static fn (string $name): string => preg_quote($name, '/'),
                            array_keys($replacements),
                        )) . ')(?![a-zA-Z0-9_\x7f-\xff])/';

                        $body = preg_replace_callback(
                            $pattern,
                            static fn (array $matches): string => $replacements[$matches[1]],
                            $body,
                        );

                        if ($body === null) {
                            if (App::config()->debugMode() || App::config()->devMode()) {
                                throw new TemplateException('Error processing the template code for ' . self::callableName($method) . ' (unable to replace variables)');
                            }

                            return $return('');
                        }
                    }
                }

                $code = trim($body);
            } else {
                if (App::config()->debugMode() || App::config()->devMode()) {
                    throw new TemplateException('Error processing the template code for ' . self::callableName($method) . ' (unable to get method core code)');
                }

                return $return('');
            }
        } catch (Exception | TemplateException $e) {
            if (App::config()->debugMode() || App::config()->devMode()) {
                throw new TemplateException($e->getMessage() ?: 'Error processing template code for ' . self::callableName($method), (int) $e->getCode(), $e);
            }

            $code = '/* Error processing method template code for ' . self::callableName($method) . ' */';
        }

        return $return($code);
    }

    /**
     * Return a string representation of a callable (usually callback)
     *
     * @param      mixed   $callable  The callable
     */
    protected static function callableName(mixed $callable): string
    {
        $name = '(unknown)';

        try {
            if (is_string($callable)) {
                // Simple function name (no namespace)
                $name = $callable;
            } elseif (is_array($callable)) {
                // Class, method
                $class = is_object($callable[0]) ? $callable[0]::class : (is_string($callable[0]) ? $callable[0] : '???');
                $fn    = is_string($fn = $callable[1]) ? $fn : '???';
                $name  = is_object($callable[0]) ? $class . '-&gt;' . $fn : $class . '::' . $fn;
            } elseif ($callable instanceof \Closure) {
                // Closure
                $reflectionFunction = new ReflectionFunction($callable);
                $ns                 = (bool) $reflectionFunction->getNamespaceName() ? $reflectionFunction->getNamespaceName() . '::' : '';
                $fn                 = $reflectionFunction->getShortName() ?: '__closure__';
                if ($ns === '') {
                    // Cope with class::method(...) forms
                    $c = $reflectionFunction->getClosureScopeClass();
                    if (!is_null($c)) {
                        $ns = $c->getName() . '::';
                    }
                }

                $name = $ns . $fn;
            } else {
                // Not yet managed, give simpler response
                $name = print_r($callable, true);
            }
        } catch (Exception) {
        }

        return $name . '()';
    }
}
