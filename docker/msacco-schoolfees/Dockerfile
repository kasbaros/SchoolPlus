FROM ubuntu:22.04
RUN apt update && apt-get update && apt upgrade -y --fix-missing
RUN rm -f /etc/localtime 
COPY Kampala /usr/share/zoneinfo/Africa/
RUN ln -s /usr/share/zoneinfo/Africa/Kampala /etc/localtime
RUN apt install -y  docker.io xz-utils curl sudo nginx gnupg git python3-pymysql python3-pip python2 openssh-server telnet unzip cron nano tcpflow wget iputils-ping net-tools man supervisor ca-certificates apt-transport-https software-properties-common lsb-release gcc g++ make

# Install nodejs v20 and npm
RUN mkdir -p /etc/apt/keyrings
RUN curl -fsSL https://deb.nodesource.com/gpgkey/nodesource-repo.gpg.key | sudo gpg --dearmor -o /etc/apt/keyrings/nodesource.gpg
RUN NODE_MAJOR=20
#RUN echo "deb [signed-by=/etc/apt/keyrings/nodesource.gpg] https://deb.nodesource.com/node_$NODE_MAJOR.x nodistro main" | sudo tee /etc/apt/sources.list.d/nodesource.list
RUN echo "deb [signed-by=/etc/apt/keyrings/nodesource.gpg] https://deb.nodesource.com/node_20.x nodistro main" | sudo tee /etc/apt/sources.list.d/nodesource.list
RUN apt-get update && apt-get install nodejs

COPY systemctl.py /usr/bin/systemctl
RUN chmod a+x /usr/bin/systemctl && systemctl enable --now ssh

# Installing PHP
RUN add-apt-repository ppa:ondrej/php -y
RUN apt-get update && apt-get -y install php8.3 php8.3-cli php8.3-pdo php8.3-mysql php8.3-zip php8.3-gd php8.3-mbstring php8.3-curl php8.3-xml php8.3-bcmath php8.3-common php8.3-fpm

RUN rm -f /etc/php/8.3/fpm/php-fpm.conf && rm -f /etc/php/8.3/fpm/pool.d/www.conf
COPY php-fpm.conf /etc/php/8.3/fpm/php-fpm.conf
COPY www.conf /etc/php/8.3/fpm/pool.d/www.conf

# PHP extensions
# cli – command line interpreter. It is used for testing PHP scripts from shell or interactive PHP scripting.
# mysql – For interacting with MySQL databases
# zip – Useful when working with compressed files
# gd – You need it to work with images
# mbstring – Management of non-ASCII strings
# curl – For making HTTP requests in PHP
# xml – Working with XML data
# bcmath – Working with precision floats
# common – Documentation, examples, and common modules for PHP

# Initiate PHP-FPM 8.3 manually
RUN systemctl enable php8.3-fpm --now

# Composer is a PHP utility for handling dependency management when building applications using PHP and many third party modules.
COPY install-composer.sh /tmp/
RUN chmod +x /tmp/install-composer.sh
WORKDIR /tmp/
RUN ./install-composer.sh && mv composer.phar /usr/local/bin/composer && composer global require "squizlabs/php_codesniffer=*" && echo "export PATH='$PATH:$HOME/.config/composer/vendor/bin'" >> ~/.bashrc && sudo -s source ~/.bashrc

RUN mkdir -p /app/development && mkdir -p /app/uat && mkdir -p /app/production
WORKDIR /app/development

EXPOSE 80 22
CMD ["/bin/bash", "-c", "systemctl start cron && systemctl start nginx && systemctl start php8.3-fpm && systemctl start supervisor && ping 8.8.8.8"]
