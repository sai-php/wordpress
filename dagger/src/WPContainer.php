<?php

namespace DaggerModule;

use Dagger\Attribute\DaggerFunction;
use Dagger\Attribute\DaggerObject;
use Dagger\Container;
use Dagger\Directory;
use Dagger\File;
use function Dagger\dag;

#[DaggerObject]
class WPContainer
{
    public function __construct(private Container $base)
    {

    }

    #[DaggerFunction]
    public function withPlugin(
        string $name,
        ?string $pluginUrl = null,
        ?File $pluginTarBall = null
    ): WPContainer {
        $pluginCode = $this->getCode($pluginUrl, $pluginTarBall);

        return new WPContainer(
            $this->base->withDirectory(
                '/usr/src/wordpress/wp-content/plugins/' . $name,
                $pluginCode,
                owner: 'www-data:www-data'
            )
        );
    }

    #[DaggerFunction]
    public function withTheme(
        string  $name,
        ?string $themeUrl = null,
        ?File $themeTarBall = null
    ): WPContainer {
        $themeCode = $this->getCode($themeUrl, $themeTarBall);

        return new WPContainer(
            $this->base->withDirectory(
                '/usr/src/wordpress/wp-content/themes/' . $name,
                $themeCode,
                owner: 'www-data:www-data'
            )
        );
    }

    #[DaggerFunction]
    public function container(): Container
    {
        return $this->base;
    }

    /**
     * @param string|null $pluginUrl
     * @param File $pluginTarBall
     * @return Directory
     */
    public function getCode(?string $pluginUrl, File $pluginTarBall): Directory
    {
        if ($pluginUrl !== null) {
            $pluginTarBall = dag()->http($pluginUrl);
        }

        $ext = pathinfo($pluginTarBall->name())['extension'] ?? 'zip';
        switch ($ext) {
            case 'gz':
            case 'tgz':
                $pluginCode = (new Tar($pluginTarBall))->extract(gzip: true, stripComponents: 1);
                break;
            case 'zip':
                $pluginCode = (new Zip($pluginTarBall))->extract(stripComponents: 1);
                break;
        }

        return $pluginCode;
    }
}